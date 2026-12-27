<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\PaymentReference\Scheme;

use Yiggle\Hive\Ordering\Application\PaymentReference\AsPaymentReferenceScheme;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemeInterface;
use Yiggle\Hive\Ordering\Domain\Model\Shop\PaymentDetails;
use Yiggle\Hive\Ordering\Domain\Shop\Mod97;

/**
 * ISO 11649: "RF", two check digits and up to 21 letters or digits, printed in groups of four.
 *
 * @internal
 */
#[AsPaymentReferenceScheme(alias: self::ALIAS)]
final readonly class CreditorReference implements PaymentReferenceSchemeInterface
{
    public const string ALIAS = PaymentDetails::DEFAULT_PAYMENT_REFERENCE_SCHEME;

    private const int MAX_REFERENCE_LENGTH = 21;

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.commerce.payment_reference.rf';
    }

    #[\Override]
    public function reference(string $invoiceNumber): string
    {
        $reference = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $invoiceNumber));
        if ($reference === '' || \strlen($reference) > self::MAX_REFERENCE_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('Invoice number "%s" does not fit a creditor reference.', $invoiceNumber));
        }
        $checkDigits = \sprintf('%02d', 98 - Mod97::of($reference . 'RF00'));

        return implode(' ', str_split('RF' . $checkDigits . $reference, 4));
    }

    #[\Override]
    public function isValid(string $reference): bool
    {
        $reference = strtoupper((string) preg_replace('/\s+/', '', $reference));
        if (preg_match('/^RF\d{2}[A-Z0-9]{1,21}$/D', $reference) !== 1) {
            return false;
        }

        return Mod97::of(substr($reference, 4) . substr($reference, 0, 4)) === 1;
    }
}
