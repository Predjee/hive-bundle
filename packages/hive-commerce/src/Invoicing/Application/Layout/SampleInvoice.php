<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Ordering\Application\PaymentReference\Scheme\CreditorReference;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * A made-up invoice the editor checks a layout against before saving it. The ticket appears twice, so the grouped
 * body mode shows what it does.
 *
 * @internal
 * @phpstan-import-type Line from InvoiceInterface
 */
final readonly class SampleInvoice implements InvoiceInterface
{
    private const string DOMAIN = 'admin';

    private const string PREFIX = 'yiggle_hive.commerce.invoice_layout.sample.';

    private const int TERM_DAYS = 14;

    private const array WORDS = ['seller', 'buyer', 'street', 'city', 'ticket', 'shirt'];

    /**
     * @param array<value-of<self::WORDS>, string> $words the sample's names and items in the editor's language
     */
    private function __construct(
        private \DateTimeImmutable $issuedAt,
        private array $words,
    ) {
    }

    public static function in(TranslatorInterface $translator, string $locale, \DateTimeImmutable $issuedAt): self
    {
        $words = [];
        foreach (self::WORDS as $word) {
            $words[$word] = $translator->trans(self::PREFIX . $word, [], self::DOMAIN, $locale);
        }

        return new self($issuedAt, $words);
    }

    #[\Override]
    public function getId(): string
    {
        return 'sample';
    }

    #[\Override]
    public function getType(): InvoiceType
    {
        return InvoiceType::Invoice;
    }

    #[\Override]
    public function getNumber(): string
    {
        return $this->issuedAt->format('Y') . '-00042';
    }

    #[\Override]
    public function getOrder(): ?OrderInterface
    {
        return null;
    }

    #[\Override]
    public function getIssueKey(): string
    {
        return 'sample';
    }

    #[\Override]
    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    #[\Override]
    public function getIssueDate(): \DateTimeImmutable
    {
        return $this->issuedAt->setTime(0, 0);
    }

    /**
     * A request to pay, so the preview shows every payment detail a layout can hold.
     */
    #[\Override]
    public function getAmountDueMinor(): int
    {
        return $this->getTotalMinor();
    }

    #[\Override]
    public function getDueDate(): \DateTimeImmutable
    {
        return $this->getIssueDate()->modify(\sprintf('+%d days', self::TERM_DAYS));
    }

    #[\Override]
    public function getPaymentTermDays(): int
    {
        return self::TERM_DAYS;
    }

    #[\Override]
    public function getPaymentReference(): string
    {
        return new CreditorReference()->reference($this->getNumber());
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
        return 5372;
    }

    #[\Override]
    public function getTaxMinor(): int
    {
        return 1128;
    }

    #[\Override]
    public function getTotalMinor(): int
    {
        return 6500;
    }

    #[\Override]
    public function getSeller(): array
    {
        return [
            'companyName' => $this->words['seller'],
            'address' => $this->words['street'],
            'postalCode' => '1234 AB',
            'city' => $this->words['city'],
            'country' => 'NL',
            'taxNumber' => 'NL000099998B57',
            'chamberOfCommerceNumber' => '12345678',
            'iban' => 'NL91 ABNA 0417 1643 00',
            'bic' => 'ABNANL2A',
            'email' => 'info@example.com',
            'chargesTax' => true,
        ];
    }

    #[\Override]
    public function getCustomer(): array
    {
        return [
            'country' => 'NL',
            'business' => false,
            'companyName' => null,
            'taxId' => null,
            'name' => $this->words['buyer'],
            'street' => $this->words['street'],
            'postalCode' => '1234 AB',
            'city' => $this->words['city'],
            'countryCode' => 'NL',
            'reference' => null,
        ];
    }

    #[\Override]
    public function getLines(): array
    {
        return [self::line($this->words['ticket'], 2500, 2066), self::line($this->words['ticket'], 2500, 2066), self::line($this->words['shirt'], 1500, 1240)];
    }

    #[\Override]
    public function getTaxBreakdown(): array
    {
        return [[
            'ratePpm' => 210000,
            'scheme' => 'origin',
            'jurisdiction' => 'NL',
            'name' => 'vat',
            'code' => 'S',
            'exemptionReason' => null,
            'netMinor' => 5372,
            'taxMinor' => 1128,
            'grossMinor' => 6500,
        ]];
    }

    #[\Override]
    public function isReverseCharged(): bool
    {
        return false;
    }

    #[\Override]
    public function getCreditedInvoiceNumber(): ?string
    {
        return null;
    }

    /**
     * @return Line
     */
    private static function line(string $label, int $grossMinor, int $netMinor): array
    {
        return [
            'kind' => 'sample',
            'label' => $label,
            'quantity' => 1,
            'unitPriceMinor' => $grossMinor,
            'unitPriceIncludesTax' => true,
            'netMinor' => $netMinor,
            'taxMinor' => $grossMinor - $netMinor,
            'grossMinor' => $grossMinor,
            'tax' => [
                'category' => 'standard',
                'ratePpm' => 210000,
                'jurisdiction' => 'NL',
                'scheme' => 'origin',
                'name' => 'vat',
                'code' => 'S',
            ],
        ];
    }
}
