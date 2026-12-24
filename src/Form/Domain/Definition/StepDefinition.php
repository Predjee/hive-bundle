<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Definition;

use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * @api
 */
final readonly class StepDefinition
{
    public string $title;

    public string $instruction;

    /**
     * @param array<string, mixed>|null $conditions
     * @param list<FieldDefinition>     $fields
     */
    public function __construct(
        public string $uuid,
        StepText $text,
        public int $position,
        public ?string $kindStep,
        public ?array $conditions,
        public array $fields,
    ) {
        $this->title = $text->title;
        $this->instruction = $text->instruction;
    }

    /**
     * @internal
     */
    public static function of(Step $step): self
    {
        $stepFields = $step->getStepFields();
        usort($stepFields, static fn (StepField $a, StepField $b): int => $a->getPosition() <=> $b->getPosition());

        return new self(
            $step->getUuid(),
            new StepText($step->getTitle(), $step->getStepInstruction()),
            $step->getPosition(),
            $step->getKindStep(),
            $step->getConditions()?->toArray(),
            array_map(FieldDefinition::of(...), $stepFields),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'position' => $this->position,
            'instruction' => $this->instruction,
            'kindStep' => $this->kindStep,
            'conditions' => $this->conditions,
            'fields' => array_map(static fn (FieldDefinition $field): array => $field->toArray(), $this->fields),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $fields = [];
        foreach (\is_array($data['fields'] ?? null) ? $data['fields'] : [] as $field) {
            if (\is_array($field)) {
                $fields[] = FieldDefinition::fromArray($field);
            }
        }
        $conditions = $data['conditions'] ?? null;
        $conditions = \is_array($conditions) ? $conditions : null;

        return new self(
            (string) ($data['uuid'] ?? ''),
            new StepText((string) ($data['title'] ?? ''), (string) ($data['instruction'] ?? '')),
            (int) ($data['position'] ?? 0),
            isset($data['kindStep']) && \is_string($data['kindStep']) ? $data['kindStep'] : null,
            $conditions,
            $fields,
        );
    }
}
