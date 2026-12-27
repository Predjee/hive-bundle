<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * The article number a business uses for a sellable item.
 *
 * @internal
 */
final readonly class Sku
{
    public const int MAX_LENGTH = 64;

    private function __construct(
        public string $value,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public static function of(string $value): self
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > self::MAX_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.invalid_sku', [
                '{max}' => self::MAX_LENGTH,
            ]);
        }

        return new self($value);
    }

    public static function optional(?string $value): ?self
    {
        return $value === null || trim($value) === '' ? null : self::of($value);
    }
}
