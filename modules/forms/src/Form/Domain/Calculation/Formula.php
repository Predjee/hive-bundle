<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Calculation;

/**
 * A sum an editor wrote with the names of questions, such as `{width} * {height}`. Kept as steps on a stack, so the browser works out
 * the same steps without reading the text itself.
 *
 * @phpstan-type FormulaStep float|array{name: string}|array{do: string, take: int<1, max>}
 * @internal
 */
final readonly class Formula
{
    public const int MAX_LENGTH = 500;

    /**
     * @param list<FormulaStep> $steps
     */
    private function __construct(
        private array $steps,
    ) {
    }

    /**
     * Null for a text that is no sum.
     */
    public static function of(string $text): ?self
    {
        if (mb_strlen($text) > self::MAX_LENGTH) {
            return null;
        }
        try {
            return new self(new FormulaReader($text)->steps());
        } catch (\DomainException) {
            return null;
        }
    }

    /**
     * @return list<string> the names of the questions it uses
     */
    public function names(): array
    {
        $names = [];
        foreach ($this->steps as $step) {
            if (\is_array($step) && isset($step['name'])) {
                $names[] = $step['name'];
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Null when there is no answer, such as a division by zero.
     *
     * @param callable(string): float $numberOf
     */
    public function result(callable $numberOf): ?float
    {
        $stack = [];
        foreach ($this->steps as $step) {
            $stack[] = match (true) {
                \is_float($step) => $step,
                isset($step['name']) => $numberOf($step['name']),
                default => Arithmetic::apply($step['do'], array_splice($stack, -$step['take'])),
            };
        }
        $result = $stack[0] ?? null;

        return $result !== null && is_finite($result) ? $result : null;
    }

    /**
     * @return list<FormulaStep>
     */
    public function toArray(): array
    {
        return $this->steps;
    }
}
