<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Website;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Measurement\MeasurementUnitsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Domain\Measurement\Unit;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Prices per unit, from what the product type says is in the product.
 *
 * @internal
 */
final readonly class UnitPrices
{
    /**
     * @param array<string, string> $units code of the unit to compare in, by family
     */
    public function __construct(
        private MeasurementUnitsInterface $measurements,
        #[Autowire(param: 'yiggle_hive.shop.price_units')]
        private array $units,
    ) {
    }

    /**
     * Null without contents, and for exactly one unit, as the price says it already.
     */
    public function of(Money $price, ProductView $item): ?UnitPrice
    {
        $content = $item->withRole(AttributeRole::Content);
        $unit = $content->family === null ? null : $this->unit($content->family);
        if ($unit === null || ! \is_int($content->raw) || $content->raw <= 0 || $content->raw === $unit->factor) {
            return null;
        }

        return new UnitPrice(new Money((int) round($price->minor * $unit->factor / $content->raw), $price->currency), $unit->symbol);
    }

    private function unit(string $family): ?Unit
    {
        return $this->measurements->unit($family, $this->units[$family] ?? '') ?? $this->measurements->largest($family);
    }
}
