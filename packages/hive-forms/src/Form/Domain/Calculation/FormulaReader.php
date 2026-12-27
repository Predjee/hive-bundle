<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Calculation;

/**
 * Multiplying and dividing go before adding; brackets go first. A decimal comma and a point both work, so a function separates its values with `;`.
 *
 * @phpstan-import-type FormulaStep from Formula
 * @internal
 */
final class FormulaReader
{
    private const string PART = '/\G\s*(?:(?<number>\d+(?:[.,]\d+)?)|\{\s*(?<name>[^{}]+?)\s*\}|(?<word>\p{L}+)|(?<sign>[-+*\/();×·÷:−–]))/u';

    private const array SAME = [
        '×' => '*',
        '·' => '*',
        'x' => '*',
        '÷' => '/',
        ':' => '/',
        '−' => '-',
        '–' => '-',
    ];

    /**
     * @var list<array{string, string}> kind and text
     */
    private array $parts = [];

    private int $at = 0;

    /**
     * @var list<FormulaStep>
     */
    private array $steps = [];

    public function __construct(
        private readonly string $text,
    ) {
    }

    /**
     * @return list<FormulaStep>
     *
     * @throws \DomainException when it is no sum
     */
    public function steps(): array
    {
        $this->split();
        $this->sum();
        if ($this->at !== \count($this->parts)) {
            throw new \DomainException('There is something behind the sum.');
        }

        return $this->steps;
    }

    private function split(): void
    {
        $text = rtrim($this->text);
        $offset = 0;
        while ($offset < \strlen($text)) {
            if (preg_match(self::PART, $text, $match, \PREG_UNMATCHED_AS_NULL, $offset) !== 1) {
                throw new \DomainException('There is a sign that does nothing.');
            }
            $offset += \strlen((string) $match[0]);
            $this->parts[] = self::part($match);
        }
    }

    /**
     * @param array<string|null> $match
     *
     * @return array{string, string}
     */
    private static function part(array $match): array
    {
        if (isset($match['number'])) {
            return ['number', str_replace(',', '.', $match['number'])];
        }
        if (isset($match['name'])) {
            return ['name', $match['name']];
        }
        $text = mb_strtolower($match['word'] ?? $match['sign'] ?? '');

        return ['sign', self::SAME[$text] ?? $text];
    }

    private function sum(): void
    {
        $this->product();
        while (($sign = $this->takeOneOf(['+', '-'])) !== null) {
            $this->product();
            $this->does($sign, 2);
        }
    }

    private function product(): void
    {
        $this->value();
        while (($sign = $this->takeOneOf(['*', '/'])) !== null) {
            $this->value();
            $this->does($sign, 2);
        }
    }

    private function value(): void
    {
        $sign = $this->takeOneOf(['-', '(', ...array_keys(Arithmetic::FUNCTIONS)]);
        if ($sign === '-') {
            $this->value();
            $this->does('neg', 1);
        } elseif ($sign === '(') {
            $this->sum();
            $this->expect(')');
        } elseif ($sign !== null) {
            $this->call($sign);
        } else {
            $this->steps[] = $this->operand();
        }
    }

    /**
     * @return float|array{name: string}
     */
    private function operand(): float|array
    {
        [$kind, $text] = $this->parts[$this->at] ?? ['', ''];
        ++$this->at;

        return match ($kind) {
            'number' => (float) $text,
            'name' => [
                'name' => $text,
            ],
            default => throw new \DomainException('A number or a question is missing.'),
        };
    }

    private function call(string $function): void
    {
        $this->expect('(');
        $this->sum();
        $count = 1;
        while ($this->takeOneOf([';']) !== null) {
            $this->sum();
            ++$count;
        }
        $this->expect(')');
        if ($count > Arithmetic::FUNCTIONS[$function]) {
            throw new \DomainException('That function takes fewer values.');
        }
        $this->does($function, $count);
    }

    /**
     * @param int<1, max> $take
     */
    private function does(string $do, int $take): void
    {
        $this->steps[] = [
            'do' => $do,
            'take' => $take,
        ];
    }

    private function expect(string $sign): void
    {
        $this->takeOneOf([$sign]) ?? throw new \DomainException('A bracket is missing.');
    }

    /**
     * @param list<string> $signs
     */
    private function takeOneOf(array $signs): ?string
    {
        [$kind, $text] = $this->parts[$this->at] ?? ['', ''];
        if ($kind !== 'sign' || ! \in_array($text, $signs, true)) {
            return null;
        }
        ++$this->at;

        return $text;
    }
}
