<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Calculation;

use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;

/**
 * The number an answer stands for: a date counts its days, a tick is 1, several choices add up, a group is its number of rows and
 * `group.field` adds up a field over its rows. What is not answered or not shown counts as 0.
 *
 * @internal
 */
final readonly class AnswerNumbers
{
    private const int DAY = 86_400;

    /**
     * @param array<string, mixed> $answers by step uuid and field name, inside a group the row under `ConditionFieldReference::CURRENT_ROW`
     */
    public function __construct(
        private array $answers,
    ) {
    }

    public function of(string $name): float
    {
        [$field, $column] = [...explode('.', $name, 2), null];
        $answer = $this->answer((string) $field);
        if (! \is_array($answer)) {
            return $column === null ? self::number($answer) : 0.0;
        }
        $rows = array_filter($answer, \is_array(...));
        if ($column !== null) {
            return array_sum(array_map(static fn (array $row): float => self::number($row[$column] ?? null), $rows));
        }

        return $rows === [] ? array_sum(array_map(self::number(...), $answer)) : (float) \count($rows);
    }

    private function answer(string $name): mixed
    {
        $row = $this->answers[ConditionFieldReference::CURRENT_ROW] ?? null;
        foreach ([$row, ...array_values($this->answers)] as $step) {
            if (\is_array($step) && \array_key_exists($name, $step)) {
                return $step[$name];
            }
        }

        return null;
    }

    private static function number(mixed $value): float
    {
        if ($value instanceof \DateTimeInterface) {
            return self::days($value->format('Y-m-d'));
        }
        if (\is_bool($value) || \is_int($value) || \is_float($value)) {
            return (float) $value;
        }
        if (! \is_string($value)) {
            return 0.0;
        }

        return match (true) {
            is_numeric($value) => (float) $value,
            // A row that was just posted holds what the visitor typed.
            preg_match('/^\s*-?\d+,\d+\s*$/D', $value) === 1 => (float) str_replace(',', '.', $value),
            preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) === 1 => self::days($value),
            default => 0.0,
        };
    }

    private static function days(string $date): float
    {
        return (float) intdiv((int) strtotime($date . ' 00:00:00 UTC'), self::DAY);
    }
}
