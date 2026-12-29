<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FixedOptionsFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\KnownAnswerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\RowContainerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * Problems the public form silently tolerates. Warnings, not refusals: an editor saves unfinished work, so the
 * aggregate cannot forbid them. Other contexts add their own through FormDefinitionCheckInterface. The visual builder
 * runs the same checks (`definitionProblems.js`).
 *
 * @internal
 */
final readonly class FormDefinitionValidator
{
    public function __construct(
        private FieldTypeRegistryInterface $fieldTypes,
        /**
         * @var iterable<FormDefinitionCheckInterface>
         */
        #[AutowireIterator(FormDefinitionCheckInterface::class)]
        private iterable $checks = [],
        private OptionSourceRegistry $optionSources = new OptionSourceRegistry(),
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(FormInterface $form): array
    {
        $references = $this->referenceCheck($form);
        $problems = [...$this->scanSteps($form, $references), ...FormMailProblems::of($form, $references)];
        foreach ($this->checks as $check) {
            $problems = [...$problems, ...$check->problems($form)];
        }

        return $problems;
    }

    /**
     * Without mails and other contexts' checks, which the form overview names on its own.
     *
     * @return list<string>
     */
    public function stepProblems(FormInterface $form): array
    {
        return $this->scanSteps($form, $this->referenceCheck($form));
    }

    /**
     * @return list<string>
     */
    private function scanSteps(FormInterface $form, ConditionReferenceCheck $references): array
    {
        $problems = [];
        $roles = [];
        foreach ($form->formSteps()->ordered() as $step) {
            $stepLabel = \sprintf('step "%s"', $step->getTitle());
            $problems = [...$problems, ...$references->problems($step->getConditions(), $stepLabel)];
            if ($step->getStepFields() === []) {
                $problems[] = \sprintf('%s has no fields.', ucfirst($stepLabel));
            }
            foreach ($step->getStepFields() as $stepField) {
                $problems = [...$problems, ...$this->fieldProblems($stepField, $stepLabel, $references, $roles)];
            }
        }

        return $problems;
    }

    /**
     * @param array<string, string> $roles labels of the fields that already hold a role, by role
     *
     * @return list<string>
     */
    private function fieldProblems(StepField $stepField, string $stepLabel, ConditionReferenceCheck $references, array &$roles): array
    {
        $field = $stepField->getField();
        $label = \sprintf('field "%s" in %s', $field->getLabel() ?: $field->getName(), $stepLabel);
        if (! $this->fieldTypes->has($field->getType())) {
            return [\sprintf('%s has the unknown type "%s".', ucfirst($label), $field->getType())];
        }
        $type = $this->fieldTypes->get($field->getType());

        return [
            ...trim($field->getLabel()) === '' ? [\sprintf('%s has no label.', ucfirst($label))] : [],
            ...self::roleProblems($field->getConfig()['role'] ?? null, $type, $label, $roles),
            ...$this->optionSourceProblems($field, $type, $label),
            ...$references->visibility($stepField->getConditions(), $stepField->isRequired(), $label),
            ...self::optionProblems($field, $label, $references),
            ...FormRowProblems::of($field, $type instanceof RowContainerFieldTypeInterface, $label, $references),
        ];
    }

    /**
     * @return list<string>
     */
    private function optionSourceProblems(Field $field, FieldTypeHandlerInterface $type, string $label): array
    {
        if ($field->getOptionSource() === null && $type instanceof KnownAnswerFieldTypeInterface) {
            return [\sprintf('%s does not say what to look at, so no rule can use it.', ucfirst($label))];
        }

        return array_any($field->getOptionSources(), fn (string $source): bool => ! $this->optionSources->has($source))
            ? [\sprintf('%s takes its options from a list that no longer exists, so it offers no options.', ucfirst($label))]
            : [];
    }

    /**
     * @return list<string>
     */
    private static function optionProblems(Field $field, string $label, ConditionReferenceCheck $references): array
    {
        $options = $field->getConfig()['options'] ?? null;
        $problems = [];
        foreach (\is_array($options) ? $options : [] as $option) {
            if (\is_array($option)) {
                $optionLabel = \sprintf('option "%s" of %s', \is_scalar($option['label'] ?? null) ? $option['label'] : '?', $label);
                $problems = [...$problems, ...$references->problems(ConditionReferenceCheck::conditions($option['conditions'] ?? null), $optionLabel)];
            }
        }

        return $problems;
    }

    /**
     * @param array<string, string> $roles labels of the fields that already hold a role, by role
     *
     * @return list<string>
     */
    private static function roleProblems(mixed $value, FieldTypeHandlerInterface $type, string $label, array &$roles): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        $role = FieldRole::fromConfig($value);
        if ($role === null || ! \in_array($role, $type->getFieldRoles(), true)) {
            return [\sprintf('%s is used for details this kind of field cannot hold.', ucfirst($label))];
        }
        if (isset($roles[$role->value])) {
            return [\sprintf('%s and %s are both used for the same details; only one field can be.', ucfirst($roles[$role->value]), $label)];
        }
        $roles[$role->value] = $label;

        return [];
    }

    /**
     * Conditions are checked against the option values per field, or null for fields without a fixed list.
     */
    private function referenceCheck(FormInterface $form): ConditionReferenceCheck
    {
        $index = [];
        foreach ($form->formSteps()->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $index[$step->getUuid()][$field->getName()] = [
                    'options' => $this->optionValues($field),
                ];
            }
        }

        return new ConditionReferenceCheck($index);
    }

    /**
     * @return list<string>|null the values the editor listed, else the type's fixed ones, else null
     */
    private function optionValues(Field $field): ?array
    {
        $options = $field->getConfig()['options'] ?? null;
        if (\is_array($options)) {
            return self::listedValues($options);
        }
        $type = $this->fieldTypes->has($field->getType()) ? $this->fieldTypes->get($field->getType()) : null;

        return $type instanceof FixedOptionsFieldTypeInterface ? $type->getFixedOptionValues() : null;
    }

    /**
     * @param array<mixed> $options
     *
     * @return list<string>
     */
    private static function listedValues(array $options): array
    {
        $values = [];
        foreach ($options as $option) {
            if (\is_array($option) && \is_scalar($option['value'] ?? null)) {
                $values[] = (string) $option['value'];
            }
        }

        return $values;
    }
}
