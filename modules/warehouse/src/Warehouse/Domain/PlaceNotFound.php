<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class PlaceNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No place with id "%s".', $id));
    }
}
