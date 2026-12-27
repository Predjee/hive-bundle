<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * Only the bundle implements this interface, so a minor release may add methods. A line's tax and a breakdown row carry
 * the EN 16931 VAT category `code` (UNCL 5305) and the VATEX `exemptionReason`, and a line its `unitCode` (UN/ECE
 * Recommendation 20). The customer carries the billing `name`, `street`, `postalCode`, `city` and business `reference`
 * the form asked, and `countryCode`, also in the seller's own country, where `country` stays null; a Dutch business
 * customer also its `chamberOfCommerceNumber` where the form asked it. The seller carries its Peppol `electronicAddress`
 * where known, and its `taxNumber` also when it charges no tax. Invoices issued before 0.7 lack these keys.
 *
 * @phpstan-type Seller array{
 *     companyName: ?string,
 *     address: ?string,
 *     postalCode: ?string,
 *     city: ?string,
 *     country: string,
 *     taxNumber: ?string,
 *     chamberOfCommerceNumber: ?string,
 *     iban: ?string,
 *     bic?: ?string,
 *     accountNumber?: ?string,
 *     bankCode?: ?string,
 *     bankName?: ?string,
 *     email: ?string,
 *     chargesTax: bool,
 *     electronicAddress?: ?string,
 * }
 * @phpstan-type Customer array{
 *     country: ?string,
 *     business: bool,
 *     companyName: ?string,
 *     taxId: ?string,
 *     name?: ?string,
 *     street?: ?string,
 *     postalCode?: ?string,
 *     city?: ?string,
 *     countryCode?: string,
 *     reference?: ?string,
 *     chamberOfCommerceNumber?: ?string,
 *     delivery?: array{name: ?string, street: ?string, postalCode: ?string, city: ?string, countryCode: ?string}|null,
 * }
 * @phpstan-type Tax array{
 *     category: string,
 *     ratePpm: int,
 *     jurisdiction: string,
 *     scheme: string,
 *     supplyKind?: string|null,
 *     name: string,
 *     code?: string,
 *     exemptionReason?: string|null,
 * }
 * @phpstan-type Line array{
 *     kind: string,
 *     label: string,
 *     quantity: int,
 *     unitPriceMinor: int,
 *     unitPriceIncludesTax: bool,
 *     netMinor: int,
 *     taxMinor: int,
 *     grossMinor: int,
 *     unitCode?: string,
 *     tax: ?Tax,
 * }
 * @phpstan-type TaxRow array{
 *     ratePpm: int,
 *     scheme: string,
 *     jurisdiction: string,
 *     name: string,
 *     code?: string|null,
 *     exemptionReason?: string|null,
 *     netMinor: int,
 *     taxMinor: int,
 *     grossMinor: int,
 * }
 * @api
 * @use-only
 */
interface InvoiceInterface
{
    public function getId(): string;

    public function getType(): InvoiceType;

    public function getNumber(): string;

    /**
     * Null once the order (with its submission) is deleted; the invoice itself stays.
     */
    public function getOrder(): ?OrderInterface;

    public function getIssueKey(): string;

    public function getIssuedAt(): \DateTimeImmutable;

    /**
     * The seller's calendar day the invoice is dated, at midnight.
     */
    public function getIssueDate(): \DateTimeImmutable;

    /**
     * Zero when the money was in before the invoice was issued, and on a credit note.
     */
    public function getAmountDueMinor(): int;

    /**
     * Only on an invoice with an amount due.
     */
    public function getDueDate(): ?\DateTimeImmutable;

    /**
     * Only on an invoice with an amount due.
     */
    public function getPaymentTermDays(): ?int;

    /**
     * What the customer writes in the transfer; only on an invoice with an amount due.
     */
    public function getPaymentReference(): ?string;

    /**
     * Whether its due date lies before the seller's calendar day and its order still has an amount open.
     */
    public function isOverdueOn(\DateTimeImmutable $sellerDay): bool;

    public function getCurrency(): string;

    public function getNetMinor(): int;

    public function getTaxMinor(): int;

    public function getTotalMinor(): int;

    /**
     * @return Seller
     */
    public function getSeller(): array;

    /**
     * @return Customer
     */
    public function getCustomer(): array;

    /**
     * @return list<Line>
     */
    public function getLines(): array;

    /**
     * Per rate, scheme and country.
     *
     * @return list<TaxRow>
     */
    public function getTaxBreakdown(): array;

    /**
     * Whether the invoice must say that the customer accounts for the VAT.
     */
    public function isReverseCharged(): bool;

    public function getCreditedInvoiceNumber(): ?string;
}
