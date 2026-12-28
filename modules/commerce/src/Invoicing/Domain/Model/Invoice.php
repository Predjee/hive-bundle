<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * A snapshot of seller, customer, lines and VAT, with the layout version it was issued with, so it never changes after
 * it is issued, not even when the order, the shop settings, the layout or the submission change or go away. It keeps
 * no hold on the order: when the order is deleted the invoice stays, as invoices outlive the answers they were for.
 *
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 * @phpstan-import-type Line from InvoiceInterface
 * @phpstan-import-type TaxRow from InvoiceInterface
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_invoices')]
#[ORM\UniqueConstraint(name: 'hive_invoices_number', columns: ['number'])]
#[ORM\UniqueConstraint(name: 'hive_invoices_order_issue', columns: ['order_id', 'issue_key'])]
final class Invoice implements InvoiceInterface
{
    public const string SERIES = 'default';

    /**
     * Credit notes carry the key of the refund they document.
     */
    public const string INVOICE_KEY = 'invoice';

    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(name: 'number', type: 'string', length: 32)]
    private string $number;

    #[ORM\Column(name: 'issue_key', type: 'string', length: 64)]
    private string $issueKey;

    #[ORM\Column(name: 'issued_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $issuedAt;

    #[ORM\ManyToOne(targetEntity: InvoiceLayoutVersion::class)]
    #[ORM\JoinColumn(name: 'layout_version_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private InvoiceLayoutVersion $layoutVersion;

    #[ORM\Column(name: 'credited_invoice_number', type: 'string', length: 32, nullable: true)]
    private ?string $creditedInvoiceNumber;

    private function __construct(
        #[ORM\Column(name: 'type', length: 20, enumType: InvoiceType::class)]
        private InvoiceType $type,
        #[ORM\ManyToOne(targetEntity: Order::class)]
        #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
        private ?Order $order,
        InvoiceIssue $issue,
        #[ORM\Embedded(class: InvoiceParties::class, columnPrefix: false)]
        private InvoiceParties $parties,
        #[ORM\Embedded(class: InvoiceLines::class, columnPrefix: false)]
        private InvoiceLines $lines,
        #[ORM\Embedded(class: InvoicePaymentTerms::class, columnPrefix: false)]
        private InvoicePaymentTerms $paymentTerms,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->number = $issue->number;
        $this->issueKey = $issue->key;
        $this->issuedAt = $issue->at;
        $this->layoutVersion = $issue->layoutVersion;
        $this->creditedInvoiceNumber = $issue->creditedNumber;
    }

    /**
     * Only the bundle implements the interface.
     */
    public static function of(InvoiceInterface $invoice): self
    {
        return $invoice instanceof self ? $invoice : throw new \LogicException(\sprintf('Expected a %s, got %s.', self::class, $invoice::class));
    }

    /**
     * Issued when the order is paid, or placed to be paid by transfer. Without a payment request the money is in and
     * nothing is due.
     */
    public static function forOrder(Order $order, ShopSettings $shop, InvoiceLayoutVersion $layoutVersion, string $number, \DateTimeImmutable $issuedAt, ?PaymentRequest $request = null): self
    {
        return new self(InvoiceType::Invoice, $order, new InvoiceIssue($number, self::INVOICE_KEY, $issuedAt, $layoutVersion), InvoiceParties::ofOrder($order, $shop), InvoiceLines::ofOrder($order), InvoicePaymentTerms::on($shop->calendarDay($issuedAt), $order->getTotal()->minor, $request));
    }

    /**
     * Issued when the payment is refunded: the same lines with negative amounts.
     */
    public static function creditNoteFor(self $invoice, ShopSettings $shop, InvoiceLayoutVersion $layoutVersion, string $number, string $issueKey, \DateTimeImmutable $issuedAt): self
    {
        return $invoice->credit($invoice->lines->negated(), $shop, new InvoiceIssue($number, $issueKey, $issuedAt, $layoutVersion, $invoice->number));
    }

    /**
     * Issued when part of an order is refunded: one line per refunded item, with what the customer paid for it.
     */
    public static function creditNoteForRefund(self $invoice, Refund $refund, ShopSettings $shop, InvoiceLayoutVersion $layoutVersion, string $number, string $issueKey, \DateTimeImmutable $issuedAt): self
    {
        return $invoice->credit(InvoiceLines::ofRefund($refund), $shop, new InvoiceIssue($number, $issueKey, $issuedAt, $layoutVersion, $invoice->number));
    }

    /**
     * The same invoice to the right addressee, in place of this one, which is credited.
     */
    public function correctedTo(InvoiceAddressee $addressee, ShopSettings $shop, InvoiceLayoutVersion $layoutVersion, string $number, \DateTimeImmutable $issuedAt): self
    {
        return new self(InvoiceType::Invoice, $this->order, new InvoiceIssue($number, self::INVOICE_KEY, $issuedAt, $layoutVersion), $this->parties->soldBy($shop)->correctedTo($addressee), $this->lines, $this->paymentTerms->reissuedOn($shop->calendarDay($issuedAt)));
    }

    public function makeWay(): void
    {
        $this->issueKey = 'replaced-' . $this->number;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getType(): InvoiceType
    {
        return $this->type;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getOrder(): ?Order
    {
        return $this->order;
    }

    public function getIssueKey(): string
    {
        return $this->issueKey;
    }

    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getCurrency(): string
    {
        return $this->lines->currency();
    }

    public function getNetMinor(): int
    {
        return $this->lines->netMinor();
    }

    public function getTaxMinor(): int
    {
        return $this->lines->taxMinor();
    }

    public function getTotalMinor(): int
    {
        return $this->lines->totalMinor();
    }

    public function getSeller(): array
    {
        return $this->parties->seller;
    }

    public function getCustomer(): array
    {
        return $this->parties->customer;
    }

    public function getLines(): array
    {
        return $this->lines->lines();
    }

    public function getTaxBreakdown(): array
    {
        return $this->lines->breakdown();
    }

    public function isReverseCharged(): bool
    {
        return $this->lines->isReverseCharged();
    }

    public function getIssueDate(): \DateTimeImmutable
    {
        return $this->paymentTerms->issueDate() ?? $this->issuedAt->setTime(0, 0);
    }

    public function getAmountDueMinor(): int
    {
        return $this->paymentTerms->amountDueMinor();
    }

    public function getDueDate(): ?\DateTimeImmutable
    {
        return $this->paymentTerms->dueDate();
    }

    public function isOverdueOn(\DateTimeImmutable $sellerDay): bool
    {
        return $this->issueKey === self::INVOICE_KEY
            && $this->paymentTerms->isPastDueOn($sellerDay)
            && $this->order !== null
            && $this->order->getOpenAmount()->minor > 0;
    }

    /**
     * @return bool true only the first time it is overdue
     */
    public function noticeOverdue(\DateTimeImmutable $sellerDay, \DateTimeImmutable $now): bool
    {
        $noticed = $this->isOverdueOn($sellerDay) ? $this->paymentTerms->withOverdueNoticed($now) : null;
        $this->paymentTerms = $noticed ?? $this->paymentTerms;

        return $noticed !== null;
    }

    /**
     * @return int|null the number of the reminder to send, from 1
     */
    public function remind(\DateTimeImmutable $sellerDay, ReminderSchedule $schedule): ?int
    {
        $reminded = $this->isOverdueOn($sellerDay) ? $this->paymentTerms->withReminderDue($sellerDay, $schedule) : null;
        $this->paymentTerms = $reminded ?? $this->paymentTerms;

        return $reminded?->remindersSent();
    }

    public function getRemindersSent(): int
    {
        return $this->paymentTerms->remindersSent();
    }

    public function getPaymentTermDays(): ?int
    {
        return $this->paymentTerms->paymentTermDays();
    }

    public function getPaymentReference(): ?string
    {
        return $this->paymentTerms->paymentReference();
    }

    public function getCreditedInvoiceNumber(): ?string
    {
        return $this->creditedInvoiceNumber;
    }

    public function getLayoutVersion(): InvoiceLayoutVersion
    {
        return $this->layoutVersion;
    }

    private function credit(InvoiceLines $lines, ShopSettings $shop, InvoiceIssue $issue): self
    {
        $this->type === InvoiceType::Invoice || throw new \LogicException('A credit note corrects an invoice, not another credit note.');

        return new self(InvoiceType::CreditNote, $this->order, $issue, $this->parties->soldBy($shop), $lines, InvoicePaymentTerms::on($shop->calendarDay($issue->at), 0));
    }
}
