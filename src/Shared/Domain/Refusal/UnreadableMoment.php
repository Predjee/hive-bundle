<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Refusal;

/**
 * No date, or none that exists. A form says so at the field it knows; anywhere else it answers as refused input.
 *
 * @internal
 */
final class UnreadableMoment extends \InvalidArgumentException implements RefusedChangeInterface
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('yiggle_hive.validation.moment', previous: $previous);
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
