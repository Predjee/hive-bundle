<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

/**
 * The shipping service a delivery method uses, and how it sends.
 *
 * @internal
 */
final readonly class ShippingChoice
{
    public const int MAX_SERVICE_LENGTH = 50;

    public const int MAX_OPTION_LENGTH = 150;

    public function __construct(
        public string $service,
        public string $option,
        public bool $toPickupPoint = false,
    ) {
    }

    /**
     * What the admin's field stores.
     */
    public function key(): string
    {
        return $this->service . '/' . $this->option;
    }
}
