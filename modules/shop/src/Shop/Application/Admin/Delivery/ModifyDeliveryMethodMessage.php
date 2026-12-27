<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

/**
 * The handler returns the changed method.
 *
 * @internal
 */
final readonly class ModifyDeliveryMethodMessage
{
    public function __construct(
        public string $id,
        public DeliveryMethodInput $input,
        public string $locale,
    ) {
    }
}
