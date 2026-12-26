<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Condition;

/**
 * @api
 */
final readonly class VisibilityMap
{
    /**
     * @param array<string, array<string, bool>> $fields
     * @param array<string, bool> $steps
     * @param array<string, array<string, mixed>> $answers visible answers without hidden row fields or options
     * @param array<string, array<string, true>> $calculated which of them the site worked out itself, so they are there without being given
     */
    public function __construct(
        private array $fields,
        private array $steps = [],
        private array $answers = [],
        private array $calculated = [],
    ) {
    }

    public function isStepVisible(string $stepUuid): bool
    {
        return $this->steps[$stepUuid] ?? false;
    }

    public function isVisible(string $stepUuid, string $fieldName): bool
    {
        return $this->fields[$stepUuid][$fieldName] ?? false;
    }

    /**
     * @param array<string, array<string, mixed>> $data
     * @return array<string, array<string, mixed>>
     */
    public function filter(array $data): array
    {
        $filtered = [];
        foreach ($data as $stepUuid => $fields) {
            if (\is_array($fields) && \array_key_exists($stepUuid, $this->fields)) {
                $filtered[$stepUuid] = $this->filterStep((string) $stepUuid, $fields) + array_intersect_key($this->answers[$stepUuid] ?? [], $this->calculated[$stepUuid] ?? []);
            }
        }

        return $filtered;
    }

    /**
     * @param array<mixed> $fields
     *
     * @return array<mixed>
     */
    private function filterStep(string $stepUuid, array $fields): array
    {
        $filtered = [];
        foreach ($fields as $name => $value) {
            // System values ("fw:" keys, such as the discount) are not fields and have no rules.
            if (str_starts_with((string) $name, 'fw:')) {
                $filtered[$name] = $value;
            } elseif ($this->fields[$stepUuid][$name] ?? false) {
                $filtered[$name] = \array_key_exists($name, $this->answers[$stepUuid] ?? []) ? $this->answers[$stepUuid][$name] : $value;
            }
        }

        return $filtered;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function toArray(): array
    {
        return $this->fields;
    }
}
