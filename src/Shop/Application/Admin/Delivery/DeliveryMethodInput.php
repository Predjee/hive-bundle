<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

/**
 * A delivery method, its name in the locale being edited; what is left out stays as it is.
 *
 * @internal
 */
final readonly class DeliveryMethodInput
{
    /**
     * @param list<array<string, mixed>>|null $rates each with `countries`, `price` and `freeFrom`
     */
    public function __construct(
        public ?string $name = null,
        public ?string $way = null,
        public ?bool $active = null,
        public ?int $position = null,
        public ?string $taxCategory = null,
        public ?array $rates = null,
    ) {
    }
}
