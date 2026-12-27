<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Domain;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class PickRoundNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function of(string $id): self
    {
        return new self(\sprintf('No pick round with id "%s".', $id));
    }
}
