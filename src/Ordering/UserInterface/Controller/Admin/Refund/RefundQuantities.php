<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\Refund;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * The quantities the refund dialog selected, as it sends them.
 *
 * @internal
 */
final class RefundQuantities
{
    /**
     * A query string sends numbers as text.
     *
     * @return array<int, int>|null quantity per row position; null for everything left
     */
    public static function from(mixed $raw): ?array
    {
        if ($raw === null) {
            return null;
        }
        if (! \is_array($raw)) {
            throw self::invalid();
        }

        $quantities = [];
        foreach ($raw as $position => $quantity) {
            \is_int($position) || throw self::invalid();
            $quantities[$position] = self::quantity($quantity);
        }

        return $quantities;
    }

    private static function quantity(mixed $raw): int
    {
        $quantity = \is_string($raw) && ctype_digit($raw) ? (int) $raw : $raw;

        return \is_int($quantity) && $quantity >= 0 ? $quantity : throw self::invalid();
    }

    private static function invalid(): BadRequestHttpException
    {
        return new BadRequestHttpException('The quantities must be a map of row to quantity.');
    }
}
