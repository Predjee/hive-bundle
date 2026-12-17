<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\PaymentReference\Scheme;

use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemeInterface;

/**
 * Ten digits from the invoice number and two check digits (the number modulo 97, 97 for none), as +++123/4567/89012+++.
 *
 * @internal
 */
#[AsPaymentReferenceScheme(alias: self::ALIAS)]
final readonly class BelgianStructuredCommunication implements PaymentReferenceSchemeInterface
{
    public const string ALIAS = 'be_structured';

    private const int BASE_DIGITS = 10;

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.payment_reference.be_structured';
    }

    #[\Override]
    public function reference(string $invoiceNumber): string
    {
        $digits = (string) preg_replace('/\D/', '', $invoiceNumber);
        if ($digits === '' || \strlen($digits) > self::BASE_DIGITS) {
            throw new \InvalidArgumentException(\sprintf('Invoice number "%s" does not fit a structured communication.', $invoiceNumber));
        }
        $base = str_pad($digits, self::BASE_DIGITS, '0', \STR_PAD_LEFT);
        $number = $base . self::checkDigits($base);

        return \sprintf('+++%s/%s/%s+++', substr($number, 0, 3), substr($number, 3, 4), substr($number, 7));
    }

    #[\Override]
    public function isValid(string $reference): bool
    {
        $digits = (string) preg_replace('/[\s+\/*]/', '', $reference);
        if (preg_match('/^\d{12}$/D', $digits) !== 1) {
            return false;
        }

        return substr($digits, 10) === self::checkDigits(substr($digits, 0, 10));
    }

    private static function checkDigits(string $base): string
    {
        $remainder = (int) $base % 97;

        return \sprintf('%02d', $remainder === 0 ? 97 : $remainder);
    }
}
