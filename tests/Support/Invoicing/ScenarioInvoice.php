<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * An issued invoice as its snapshot holds it, for the e-invoice scenarios.
 *
 * @phpstan-import-type Seller from InvoiceInterface
 * @phpstan-import-type Customer from InvoiceInterface
 * @phpstan-import-type Line from InvoiceInterface
 * @phpstan-import-type TaxRow from InvoiceInterface
 */
final readonly class ScenarioInvoice implements InvoiceInterface
{
    /**
     * @param Seller     $seller
     * @param Customer   $customer
     * @param list<Line> $lines
     */
    public function __construct(
        private array $seller,
        private array $customer,
        private array $lines,
        private InvoiceType $type = InvoiceType::Invoice,
        private int $amountDueMinor = 0,
        private ?string $creditedInvoiceNumber = null,
        private ?OrderInterface $order = null,
    ) {
    }

    #[\Override]
    public function getId(): string
    {
        return 'scenario';
    }

    #[\Override]
    public function getType(): InvoiceType
    {
        return $this->type;
    }

    #[\Override]
    public function getNumber(): string
    {
        return $this->type === InvoiceType::CreditNote ? '2027-00002' : '2027-00001';
    }

    #[\Override]
    public function getOrder(): ?OrderInterface
    {
        return $this->order;
    }

    #[\Override]
    public function getIssueKey(): string
    {
        return 'invoice';
    }

    #[\Override]
    public function getIssuedAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2027-03-01 10:00');
    }

    #[\Override]
    public function getIssueDate(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2027-03-01');
    }

    #[\Override]
    public function getAmountDueMinor(): int
    {
        return $this->amountDueMinor;
    }

    #[\Override]
    public function getDueDate(): ?\DateTimeImmutable
    {
        return $this->amountDueMinor > 0 ? new \DateTimeImmutable('2027-03-15') : null;
    }

    #[\Override]
    public function getPaymentTermDays(): ?int
    {
        return $this->amountDueMinor > 0 ? 14 : null;
    }

    #[\Override]
    public function getPaymentReference(): ?string
    {
        return $this->amountDueMinor > 0 ? 'RF18539007547034' : null;
    }

    #[\Override]
    public function isOverdueOn(\DateTimeImmutable $sellerDay): bool
    {
        return false;
    }

    #[\Override]
    public function getCurrency(): string
    {
        return 'EUR';
    }

    #[\Override]
    public function getNetMinor(): int
    {
        return array_sum(array_column($this->lines, 'netMinor'));
    }

    #[\Override]
    public function getTaxMinor(): int
    {
        return array_sum(array_column($this->lines, 'taxMinor'));
    }

    #[\Override]
    public function getTotalMinor(): int
    {
        return $this->getNetMinor() + $this->getTaxMinor();
    }

    #[\Override]
    public function getSeller(): array
    {
        return $this->seller;
    }

    #[\Override]
    public function getCustomer(): array
    {
        return $this->customer;
    }

    #[\Override]
    public function getLines(): array
    {
        return $this->lines;
    }

    #[\Override]
    public function getTaxBreakdown(): array
    {
        $rows = [];
        foreach ($this->lines as $line) {
            $tax = $line['tax'];
            if ($tax === null) {
                continue;
            }
            $key = ($tax['code'] ?? '') . '|' . $tax['ratePpm'];
            $rows[$key] ??= [
                'ratePpm' => $tax['ratePpm'],
                'scheme' => $tax['scheme'],
                'jurisdiction' => $tax['jurisdiction'],
                'name' => $tax['name'],
                'code' => $tax['code'] ?? null,
                'exemptionReason' => $tax['exemptionReason'] ?? null,
                'netMinor' => 0,
                'taxMinor' => 0,
                'grossMinor' => 0,
            ];
            $rows[$key]['netMinor'] += $line['netMinor'];
            $rows[$key]['taxMinor'] += $line['taxMinor'];
            $rows[$key]['grossMinor'] += $line['grossMinor'];
        }

        return array_values($rows);
    }

    #[\Override]
    public function isReverseCharged(): bool
    {
        return false;
    }

    #[\Override]
    public function getCreditedInvoiceNumber(): ?string
    {
        return $this->creditedInvoiceNumber;
    }
}
