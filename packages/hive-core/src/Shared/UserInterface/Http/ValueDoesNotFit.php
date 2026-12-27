<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * @internal
 */
final class ValueDoesNotFit extends \DomainException implements RefusedChangeInterface
{
    public function __construct(\Throwable $previous)
    {
        parent::__construct('yiggle_hive.validation.does_not_fit', previous: $previous);
    }

    #[\Override]
    public function property(): string
    {
        return '';
    }

    #[\Override]
    public function parameters(): array
    {
        return [];
    }
}
