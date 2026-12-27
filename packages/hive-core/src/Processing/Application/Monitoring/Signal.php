<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\Application\Monitoring;

/**
 * One figure on the dashboard. `yiggle_hive.processing.signal.<key>` holds its `label` and its `hint`.
 *
 * @api
 */
final readonly class Signal
{
    /**
     * @param list<string>              $details lines that name what is wrong, shown as they are
     * @param array<string, int|string> $hint    parameters of its hint, such as after how many minutes it counts
     */
    public function __construct(
        public string $key,
        public SignalStatus $status,
        public ?int $count = null,
        public ?\DateTimeImmutable $at = null,
        public array $details = [],
        public array $hint = [],
    ) {
    }

    /**
     * Something that should not be there: well at zero, `$whenAboveZero` otherwise, unknown when it could not be counted.
     *
     * @param array<string, int|string> $hint
     */
    public static function counting(string $key, ?int $count, SignalStatus $whenAboveZero, array $hint = []): self
    {
        return new self($key, match (true) {
            $count === null => SignalStatus::Unknown,
            $count > 0 => $whenAboveZero,
            default => SignalStatus::Ok,
        }, $count, hint: $hint);
    }
}
