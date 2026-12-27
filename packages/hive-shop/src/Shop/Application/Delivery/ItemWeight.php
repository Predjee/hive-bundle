<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Yiggle\Hive\Catalog\Application\Measurement\MeasurementUnitsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Shop\Application\Cart\SellableItem;

/**
 * What one unit weighs, for what sending costs: the property that says so, else its contents when those are weighed.
 *
 * @internal
 */
final readonly class ItemWeight
{
    private const string FAMILY = 'weight';

    public function __construct(
        private MeasurementUnitsInterface $measurements,
    ) {
    }

    /**
     * 0 when the catalogue does not know.
     */
    public function grams(SellableItem $item): int
    {
        return $this->gramsOf($item->shown);
    }

    public function gramsOf(ProductView $shown): int
    {
        $gram = $this->measurements->unit(self::FAMILY, 'g')->factor ?? 1000;
        foreach ([AttributeRole::Weight, AttributeRole::Content] as $role) {
            $value = $shown->withRole($role);
            if ($value->family === self::FAMILY && \is_int($value->raw) && $value->raw > 0) {
                return (int) ceil($value->raw / $gram);
            }
        }

        return 0;
    }
}
