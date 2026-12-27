<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

/**
 * @internal
 */
final readonly class StepFieldInput
{
    /**
     * @param array<string, mixed>|null $conditions
     */
    public function __construct(
        public FieldInput $field,
        public ?string $id = null,
        public StepFieldSettingsInput $settings = new StepFieldSettingsInput(),
        public ?array $conditions = null,
    ) {
    }

    /**
     * The label, or the name while the editor has not labelled it.
     */
    public function displayName(): string
    {
        return $this->field->label ?: $this->field->name;
    }
}
