<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * When submissions were made: from the start of `from` up to, not including, `until`. Either end may be open.
 *
 * @api
 */
final readonly class CreatedPeriod
{
    public function __construct(
        public ?\DateTimeImmutable $from = null,
        public ?\DateTimeImmutable $until = null,
    ) {
    }

    /**
     * Sulu sends `Y-m-d` days, or a moment of which only the day counts; the last day is included.
     */
    public static function ofDays(mixed $from, mixed $to): self
    {
        return new self(self::day($from), self::day($to)?->modify('+1 day'));
    }

    /**
     * Only what lies in both.
     */
    public function and(self $other): self
    {
        return new self(
            $this->from === null || $other->from === null ? $this->from ?? $other->from : max($this->from, $other->from),
            $this->until === null || $other->until === null ? $this->until ?? $other->until : min($this->until, $other->until),
        );
    }

    private static function day(mixed $value): ?\DateTimeImmutable
    {
        if (! \is_string($value) || $value === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable(substr($value, 0, 10) . ' 00:00:00');
        } catch (\Exception) {
            return null;
        }
    }
}
