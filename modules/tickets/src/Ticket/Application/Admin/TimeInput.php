<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * One time, as its row on the screen sends it.
 *
 * @internal
 */
final readonly class TimeInput
{
    private function __construct(
        public ?int $places,
        public mixed $surcharge,
        public ?string $from,
        public ?string $until,
        public ?bool $closed,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function of(array $data): self
    {
        return new self(WholeNumber::of($data['places'] ?? null), $data['surcharge'] ?? null, OccasionInput::text($data, 'from') ?: null, OccasionInput::text($data, 'until') ?: null, \is_bool($data['closed'] ?? null) ? $data['closed'] : null);
    }
}
