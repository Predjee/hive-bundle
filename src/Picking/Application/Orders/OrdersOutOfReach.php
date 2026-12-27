<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * A source gives no answer now. Rounds go on; its orders come back when it does.
 *
 * @api
 */
final class OrdersOutOfReach extends \RuntimeException implements RefusedChangeInterface
{
    /**
     * @param string $name what people know the source by, such as `WooCommerce`
     */
    public function __construct(
        public readonly string $name,
        ?\Throwable $previous = null,
    ) {
        parent::__construct('yiggle_hive.picking.error.out_of_reach', previous: $previous);
    }

    #[\Override]
    public function property(): string
    {
        return '';
    }

    #[\Override]
    public function parameters(): array
    {
        return [
            '{name}' => $this->name,
        ];
    }
}
