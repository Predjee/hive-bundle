<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * @api
 */
final readonly class ShippingContact
{
    public function __construct(
        public ?string $company = null,
        public ?string $email = null,
        public ?string $phone = null,
    ) {
    }
}
