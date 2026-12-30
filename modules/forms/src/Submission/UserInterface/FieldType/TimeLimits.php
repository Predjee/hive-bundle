<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType;

use Yiggle\Hive\Form\Domain\Model\FieldConfig;

/**
 * Between which times an answer has to be. From 22:00 to 02:00 is past midnight, as browsers read it too.
 *
 * @internal
 */
final readonly class TimeLimits
{
    private function __construct(
        public ?string $first,
        public ?string $last,
    ) {
    }

    public static function of(FieldConfig $settings): self
    {
        return new self(self::time($settings->string('min')), self::time($settings->string('max')));
    }

    /**
     * As `09:30`, or null when it is no time.
     */
    public static function time(string $typed): ?string
    {
        return preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)$/D', trim($typed), $parts) === 1 ? \sprintf('%02d:%s', $parts[1], $parts[2]) : null;
    }

    public function allow(string $time): bool
    {
        $isAfterFirst = $this->first === null || $time >= $this->first;
        $isBeforeLast = $this->last === null || $time <= $this->last;

        return $this->first !== null && $this->last !== null && $this->first > $this->last
            ? $isAfterFirst || $isBeforeLast
            : $isAfterFirst && $isBeforeLast;
    }

    /**
     * @return array<string, string> for the input of the browser
     */
    public function attributes(): array
    {
        return array_filter([
            'min' => $this->first,
            'max' => $this->last,
        ], \is_string(...));
    }
}
