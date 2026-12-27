<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Sale;

/**
 * A sale that cannot be: the field it is about and why, as a translation key of the `admin` domain.
 *
 * @internal
 */
final class SaleRefused extends \DomainException
{
    private function __construct(
        public readonly string $field,
        string $reason,
    ) {
        parent::__construct($reason);
    }

    public static function at(string $field, string $reason): self
    {
        return new self($field, 'yiggle_hive.shop.sale.' . $reason);
    }
}
