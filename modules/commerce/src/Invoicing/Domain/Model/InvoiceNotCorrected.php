<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;
use Yiggle\Hive\Shared\Domain\Refusal\RefusesAsAWhole;

/**
 * @internal
 */
final class InvoiceNotCorrected extends \DomainException implements RefusedChangeInterface
{
    use RefusesAsAWhole;

    private const string REASON = 'yiggle_hive.commerce.invoice_correction.error.';

    public static function none(): self
    {
        return new self(self::REASON . 'none');
    }

    public static function nobody(): self
    {
        return new self(self::REASON . 'nobody');
    }

    public static function tooLong(): self
    {
        return new self(self::REASON . 'too_long');
    }

    public static function needsTaxId(): self
    {
        return new self(self::REASON . 'needs_tax_id');
    }

    public static function businessDetails(): self
    {
        return new self(self::REASON . 'business_details');
    }
}
