<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

/**
 * The handler returns the new method.
 *
 * @internal
 */
final readonly class CreateDeliveryMethodMessage
{
    public function __construct(
        public DeliveryMethodInput $input,
        public string $locale,
    ) {
    }
}
