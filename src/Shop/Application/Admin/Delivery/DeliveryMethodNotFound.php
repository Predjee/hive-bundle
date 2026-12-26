<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Delivery;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class DeliveryMethodNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No delivery method with id "%s".', $id));
    }
}
