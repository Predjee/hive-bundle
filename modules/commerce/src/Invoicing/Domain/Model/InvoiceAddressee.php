<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Yiggle\Hive\Ordering\Domain\Model\BillingDetails;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;

/**
 * Whom an invoice is addressed to, as an editor corrects it. The country is not among it: the tax was worked out for that.
 *
 * @phpstan-import-type Customer from InvoiceInterface
 * @internal
 */
final readonly class InvoiceAddressee
{
    /**
     * The longest each may be, by field.
     */
    public const array LIMITS = [
        'companyName' => 255,
        'name' => BillingDetails::MAX_NAME_LENGTH,
        'street' => BillingDetails::MAX_STREET_LENGTH,
        'postalCode' => BillingDetails::MAX_POSTAL_CODE_LENGTH,
        'city' => BillingDetails::MAX_CITY_LENGTH,
        'taxId' => CustomerTaxProfile::MAX_TAX_ID_LENGTH,
        'reference' => BillingDetails::MAX_REFERENCE_LENGTH,
    ];

    /**
     * @param array<string, string|null> $fields
     */
    private function __construct(
        public array $fields,
    ) {
    }

    /**
     * @param array<mixed> $entered
     *
     * @throws InvoiceNotCorrected
     */
    public static function entered(array $entered): self
    {
        $fields = [];
        foreach (self::LIMITS as $field => $limit) {
            $fields[$field] = self::text($entered[$field] ?? null, $limit);
        }
        if ($fields['companyName'] === null && $fields['name'] === null) {
            throw InvoiceNotCorrected::nobody();
        }

        return new self($fields);
    }

    private static function text(mixed $entered, int $limit): ?string
    {
        $text = \is_string($entered) ? trim($entered) : '';
        if (mb_strlen($text) > $limit) {
            throw InvoiceNotCorrected::tooLong();
        }

        return $text === '' ? null : $text;
    }

    /**
     * @param Customer $customer
     */
    public static function of(array $customer): self
    {
        return new self([
            'companyName' => $customer['companyName'],
            'name' => $customer['name'] ?? null,
            'street' => $customer['street'] ?? null,
            'postalCode' => $customer['postalCode'] ?? null,
            'city' => $customer['city'] ?? null,
            'taxId' => $customer['taxId'],
            'reference' => $customer['reference'] ?? null,
        ]);
    }

    /**
     * @param Customer $customer
     *
     * @return Customer
     */
    public function on(array $customer): array
    {
        return [
            'business' => $customer['business'] || $this->fields['companyName'] !== null,
            'companyName' => $this->fields['companyName'],
            'taxId' => $this->fields['taxId'],
            'name' => $this->fields['name'],
            'street' => $this->fields['street'],
            'postalCode' => $this->fields['postalCode'],
            'city' => $this->fields['city'],
            'reference' => $this->fields['reference'],
        ] + $customer;
    }
}
