<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Http;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * @internal
 */
final class ValueDoesNotFit extends \DomainException implements RefusedChangeInterface
{
    private function __construct(string $message, \Throwable $previous)
    {
        parent::__construct($message, previous: $previous);
    }

    public static function tooLarge(\Throwable $previous): self
    {
        return new self('yiggle_hive.validation.does_not_fit', $previous);
    }

    public static function inUse(\Throwable $previous): self
    {
        return new self('yiggle_hive.validation.in_use', $previous);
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
