<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Order;

/**
 * The country stays: the delivery costs and the tax were worked out for it.
 *
 * @internal
 */
final readonly class ChangeAddressMessage
{
    public function __construct(
        public string $submissionUuid,
        public string $name,
        public string $street,
        public string $postalCode,
        public string $city,
    ) {
    }
}
