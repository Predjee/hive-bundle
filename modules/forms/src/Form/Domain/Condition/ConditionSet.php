<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Condition;

/**
 * @api
 */
final readonly class ConditionSet
{
    /**
     * @param list<ConditionRule> $rules
     */
    public function __construct(
        public string $match = 'all',
        public array $rules = []
    ) {
        if (! \in_array($match, ['all', 'any'], true) || ! array_is_list($rules) || ! array_all($rules, self::isRule(...))) {
            throw new \InvalidArgumentException('Conditions require all or any and a flat list of rules.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (! \is_string($data['match'] ?? null) || ! \is_array($data['rules'] ?? null) || ! array_is_list($data['rules'])) {
            throw new \InvalidArgumentException('Invalid condition set.');
        }
        $rules = [];
        foreach ($data['rules'] as $rule) {
            if (! \is_array($rule)) {
                throw new \InvalidArgumentException('Invalid condition rule.');
            }
            $rules[] = ConditionRule::fromArray($rule);
        }

        return new self($data['match'], $rules);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'match' => $this->match,
            'rules' => array_map(static fn (ConditionRule $rule): array => $rule->toArray(), $this->rules),
        ];
    }

    /**
     * Such as "is A" and "is B" on one field, so what they show stays hidden. Mirrors `rulesContradict()` in
     * `assets/admin/form/builder/definitionProblems.js`.
     */
    public function contradicts(): bool
    {
        if ($this->match !== 'all') {
            return false;
        }

        foreach ($this->rules as $index => $rule) {
            foreach (\array_slice($this->rules, $index + 1) as $other) {
                if (self::pairContradicts($rule, $other)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function isRule(mixed $rule): bool
    {
        return $rule instanceof ConditionRule;
    }

    private static function pairContradicts(ConditionRule $a, ConditionRule $b): bool
    {
        if ($a->field->stepUuid !== $b->field->stepUuid || $a->field->fieldName !== $b->field->fieldName) {
            return false;
        }

        return $a->operator->isOppositeOf($b->operator) || self::valuesContradict($a, $b);
    }

    /**
     * "Is x" with "is y", or "is x" with "is not x", can never both hold.
     */
    private static function valuesContradict(ConditionRule $a, ConditionRule $b): bool
    {
        if (! \is_scalar($a->value) || ! \is_scalar($b->value)) {
            return false;
        }
        $same = (string) $a->value === (string) $b->value;

        return match ([$a->operator, $b->operator]) {
            [ConditionOperator::Is, ConditionOperator::Is] => ! $same,
            [ConditionOperator::Is, ConditionOperator::IsNot], [ConditionOperator::IsNot, ConditionOperator::Is] => $same,
            default => false,
        };
    }
}
