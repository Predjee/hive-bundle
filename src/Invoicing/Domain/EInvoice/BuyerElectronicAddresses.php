<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * The Peppol participant ids a buyer is likely registered under, most likely first: a Belgian buyer by its enterprise
 * number, a Dutch one by its chamber of commerce number, then every EU buyer by its VAT number.
 *
 * @internal
 */
final class BuyerElectronicAddresses
{
    private const string BELGIAN_ENTERPRISE_NUMBER = '0208';

    private const string DUTCH_CHAMBER_OF_COMMERCE = '0106';

    /**
     * Peppol EAS codes of the VAT number per EU country.
     */
    private const array VAT_SCHEMES = [
        'AT' => '9914',
        'BE' => '9925',
        'BG' => '9926',
        'CY' => '9928',
        'CZ' => '9929',
        'DE' => '9930',
        'EE' => '9931',
        'ES' => '9920',
        'FI' => '0213',
        'FR' => '9957',
        'GR' => '9933',
        'HR' => '9934',
        'HU' => '9910',
        'IE' => '9935',
        'IT' => '0211',
        'LT' => '9937',
        'LU' => '9938',
        'LV' => '9939',
        'MT' => '9943',
        'NL' => '9944',
        'PL' => '9945',
        'PT' => '9946',
        'RO' => '9947',
        'SI' => '9949',
        'SK' => '9950',
    ];

    private function __construct()
    {
    }

    /**
     * @param string|null $vatNumber without spaces, with its country prefix
     *
     * @return list<EInvoiceIdentifier>
     */
    public static function candidates(string $country, ?string $vatNumber, ?string $chamberOfCommerceNumber): array
    {
        $candidates = [];
        $registration = preg_replace('/\D/', '', $chamberOfCommerceNumber ?? '') ?? '';
        $vatDigits = preg_replace('/\D/', '', $vatNumber ?? '') ?? '';
        if ($country === 'BE' && \strlen($vatDigits) === 10) {
            $candidates[] = EInvoiceIdentifier::of(self::BELGIAN_ENTERPRISE_NUMBER, $vatDigits);
        }
        if ($country === 'NL' && \strlen($registration) === 8) {
            $candidates[] = EInvoiceIdentifier::of(self::DUTCH_CHAMBER_OF_COMMERCE, $registration);
        }
        $vatScheme = self::VAT_SCHEMES[$country] ?? null;
        if ($vatScheme !== null && $vatNumber !== null && $vatNumber !== '') {
            $candidates[] = EInvoiceIdentifier::of($vatScheme, $vatNumber);
        }

        return $candidates;
    }
}
