<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

/**
 * @internal
 */
final readonly class RemoveDeliveryMethodMessage
{
    public function __construct(
        public string $id,
    ) {
    }
}
