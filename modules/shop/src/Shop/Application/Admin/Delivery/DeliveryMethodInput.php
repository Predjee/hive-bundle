<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

/**
 * A delivery method, its name in the locale being edited; what is left out stays as it is.
 *
 * @internal
 */
final class DeliveryMethodInput
{
    public ?string $name = null;

    public ?string $way = null;

    public ?bool $active = null;

    public ?bool $beforePayment = null;

    public ?int $position = null;

    public ?string $taxCategory = null;

    /**
     * A shipping service and how it sends, such as `Sendcloud/postnl:standard`; anything else for a label made by hand.
     */
    public ?string $shipping = null;

    /**
     * @var list<array<string, mixed>>|null each with `countries`, `price`, `freeFrom` and `maxWeight` in kilos
     */
    public ?array $rates = null;
}
