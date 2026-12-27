<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceRoute;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;

/**
 * How an invoice went out as an e-invoice: one per invoice, so it is sent once. A temporary failure is tried again
 * until the attempts run out; the last technical error is kept for the Processing dashboard. The route is found when
 * the invoice is issued, so the mail that links it knows whether to carry the e-invoice.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_einvoice_delivery')]
#[ORM\UniqueConstraint(name: 'hive_einvoice_delivery_invoice', columns: ['invoice_id'])]
#[ORM\Index(name: 'hive_einvoice_delivery_message', columns: ['channel', 'message_id'])]
#[ORM\Index(name: 'hive_einvoice_delivery_status', columns: ['status', 'updated_at'])]
class EInvoiceDelivery
{
    public const int MAX_ATTEMPTS = 5;

    public const int MAX_ERROR_LENGTH = 1000;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'channel', type: 'string', length: 40, nullable: true)]
    private ?string $channel = null;

    #[ORM\Column(name: 'recipient', type: 'string', length: 64, nullable: true)]
    private ?string $recipient = null;

    #[ORM\Column(name: 'message_id', type: 'string', length: 100, nullable: true)]
    private ?string $messageId = null;

    #[ORM\Column(name: 'status', type: 'string', length: 20, enumType: EInvoiceDeliveryStatus::class)]
    private EInvoiceDeliveryStatus $status = EInvoiceDeliveryStatus::Queued;

    #[ORM\Column(name: 'attempts', type: 'smallint', options: [
        'default' => 0,
    ])]
    private int $attempts = 0;

    #[ORM\Column(name: 'last_error', type: 'string', length: self::MAX_ERROR_LENGTH, nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(name: 'by_mail', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $byMail = false;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    private function __construct(
        #[ORM\Column(name: 'invoice_id', type: 'string', length: 36)]
        private string $invoiceId,
        #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt,
    ) {
        $this->updatedAt = $createdAt;
    }

    public static function queue(string $invoiceId, \DateTimeImmutable $now): self
    {
        return new self($invoiceId, $now);
    }

    public function routed(EInvoiceRoute $route, \DateTimeImmutable $now): void
    {
        $this->channel = $route->channel;
        $this->recipient = $route->recipient->toString();
        $this->updatedAt = $now;
    }

    public function route(): ?EInvoiceRoute
    {
        $recipient = EInvoiceIdentifier::tryFrom($this->recipient);

        return $this->channel === null || $recipient === null ? null : new EInvoiceRoute($this->channel, $recipient);
    }

    public function sent(EInvoiceRoute $route, EInvoiceReceipt $receipt, \DateTimeImmutable $now): void
    {
        $this->routed($route, $now);
        $this->messageId = $receipt->messageId;
        $this->settle($receipt->status, null, $now);
    }

    /**
     * No channel reaches the buyer, or the invoice lacks what an e-invoice needs; the mail carries the files.
     */
    public function notReached(?string $why, \DateTimeImmutable $now): void
    {
        $this->settle(EInvoiceDeliveryStatus::NotReached, $why, $now);
    }

    /**
     * @return bool whether it may be tried again
     */
    public function attemptFailed(string $error, \DateTimeImmutable $now): bool
    {
        ++$this->attempts;
        if ($this->attempts >= self::MAX_ATTEMPTS) {
            $this->failed($error, $now);

            return false;
        }
        $this->lastError = self::shortened($error);
        $this->updatedAt = $now;

        return true;
    }

    public function failed(string $error, \DateTimeImmutable $now): void
    {
        $this->settle(EInvoiceDeliveryStatus::Failed, $error, $now);
    }

    /**
     * A later word from the channel; a delivery already settled keeps its status.
     */
    public function update(EInvoiceStatusUpdate $update, \DateTimeImmutable $now): void
    {
        if ($this->status->isFinal() || $update->status === $this->status) {
            return;
        }
        $this->settle($update->status, $update->detail, $now);
    }

    /**
     * Once no network takes it, the buyer gets it by mail.
     *
     * @return bool whether that is so from now on, so a mail that went without it must follow
     */
    public function fallBackToMail(): bool
    {
        if ($this->byMail || ! \in_array($this->status, [EInvoiceDeliveryStatus::NotReached, EInvoiceDeliveryStatus::Failed], true)) {
            return false;
        }

        $this->byMail = true;

        return true;
    }

    public function isByMail(): bool
    {
        return $this->byMail;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function isPending(): bool
    {
        return $this->status === EInvoiceDeliveryStatus::Queued;
    }

    public function invoiceId(): string
    {
        return $this->invoiceId;
    }

    public function status(): EInvoiceDeliveryStatus
    {
        return $this->status;
    }

    public function channel(): ?string
    {
        return $this->channel;
    }

    public function recipient(): ?string
    {
        return $this->recipient;
    }

    public function messageId(): ?string
    {
        return $this->messageId;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    private function settle(EInvoiceDeliveryStatus $status, ?string $detail, \DateTimeImmutable $now): void
    {
        $this->status = $status;
        $this->lastError = $detail === null ? $this->lastError : self::shortened($detail);
        $this->updatedAt = $now;
    }

    private static function shortened(string $error): string
    {
        return mb_substr($error, 0, self::MAX_ERROR_LENGTH);
    }
}
