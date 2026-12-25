<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface\Controller\Admin;

use Yiggle\Hive\Discount\Domain\Model\DiscountConditions;

/**
 * @internal
 */
final class DiscountConditionFields
{
    /**
     * @return array{minimum: string|null, skipsSurcharges: bool}
     */
    public static function of(DiscountConditions $conditions): array
    {
        return [
            'minimum' => $conditions->minimumMinor === 0 ? null : number_format($conditions->minimumMinor / 100, 2, '.', ''),
            'skipsSurcharges' => ! $conditions->coversSurcharges,
        ];
    }
}
