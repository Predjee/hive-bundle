<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Condition;

use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;

/**
 * An answer that cannot be compared, such as an object or a list holding an array, never matches.
 *
 * @internal
 */
final readonly class ConditionRuleMatcher
{
    public function matches(ConditionRule $rule, mixed $answer): bool
    {
        if ($answer instanceof \DateTimeInterface) {
            $answer = $answer->format('Y-m-d');
        }
        if (! \is_scalar($answer) && ! \is_array($answer) && $answer !== null) {
            return false;
        }
        $asksPresence = $rule->operator === ConditionOperator::IsFilled || $rule->operator === ConditionOperator::IsEmpty;

        return ($asksPresence || self::isComparable($answer)) && $this->compare($rule, $answer);
    }

    private static function isEmpty(mixed $answer): bool
    {
        return $answer === null || $answer === false || $answer === [] || (\is_string($answer) && trim($answer) === '');
    }

    private static function isComparable(mixed $answer): bool
    {
        if (\is_float($answer)) {
            return is_finite($answer);
        }

        return ! \is_array($answer)
            || (array_is_list($answer) && array_all($answer, static fn (mixed $value): bool => \is_scalar($value) && (! \is_float($value) || is_finite($value))));
    }

    private function compare(ConditionRule $rule, mixed $answer): bool
    {
        return match ($rule->operator) {
            ConditionOperator::IsFilled => ! self::isEmpty($answer),
            ConditionOperator::IsEmpty => self::isEmpty($answer),
            ConditionOperator::Is => $this->contains($answer, [$rule->value]),
            ConditionOperator::IsNot => ! $this->contains($answer, [$rule->value]),
            ConditionOperator::IsOneOf => $this->contains($answer, $rule->value),
            ConditionOperator::IsNoneOf => ! $this->contains($answer, $rule->value),
            ConditionOperator::IsChecked => \in_array($answer, [true, 1, '1', 'true', 'on'], true),
            ConditionOperator::IsNotChecked => \in_array($answer, [null, false, 0, '0', '', 'false', 'off'], true),
            ConditionOperator::GreaterThan => $this->isNumeric($answer) && $answer > $rule->value,
            ConditionOperator::LessThan => $this->isNumeric($answer) && $answer < $rule->value,
            ConditionOperator::Contains => \is_string($answer) && \is_string($rule->value) && mb_stripos($answer, trim($rule->value)) !== false,
        };
    }

    /**
     * @param list<mixed> $expected
     */
    private function contains(mixed $answer, array $expected): bool
    {
        $values = \is_array($answer) ? $answer : [$answer];
        foreach ($values as $value) {
            foreach ($expected as $candidate) {
                if (\is_scalar($value) && \is_scalar($candidate) && $this->scalarString($value) === $this->scalarString($candidate)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function scalarString(string|int|float|bool $value): string
    {
        return \is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    private function isNumeric(mixed $value): bool
    {
        return (\is_int($value) || \is_float($value) || \is_string($value)) && is_numeric($value) && is_finite((float) $value);
    }
}
