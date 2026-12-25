<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

/**
 * @internal
 */
final class DeliveryMethodNotFound extends \RuntimeException
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No delivery method with id "%s".', $id));
    }
}
