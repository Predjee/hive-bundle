<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

/**
 * @internal
 */
final class ReturnNotFound extends \DomainException
{
    public static function withId(string $id): self
    {
        return new self(\sprintf('There is no return "%s".', $id));
    }
}
