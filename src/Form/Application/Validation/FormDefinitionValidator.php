<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Validation;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\FixedOptionsFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\RowContainerFieldTypeInterface;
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
        #[AutowireIterator(FormDefinitionCheckInterface::TAG)]
        private iterable $checks = [],
        private OptionSourceRegistry $optionSources = new OptionSourceRegistry(),
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(FormInterface $form): array
    {
        $fields = $this->fieldIndex($form);
        $problems = [...$this->scanSteps($form, $fields), ...$this->mailProblems($form, $fields)];
        foreach ($this->checks as $check) {
            $problems = [...$problems, ...$check->problems($form)];
        }

        return $problems;
    }

    /**
     * @param array<string, array<string, array{options: list<string>|null}>> $fields
     *
     * @return list<string>
     */
    private function mailProblems(FormInterface $form, array $fields): array
    {
        $problems = [];
        foreach ($form->getMailSettings()->adminMail()->receivers() as $index => $receiver) {
            $receiverLabel = \sprintf('receiver %d (%s)', $index + 1, $receiver['email']);
            if (filter_var($receiver['email'], \FILTER_VALIDATE_EMAIL) === false) {
                $problems[] = \sprintf('%s is not a valid e-mail address.', ucfirst($receiverLabel));
            }
            $problems = [...$problems, ...new ConditionReferenceCheck($fields)->problems(ConditionReferenceCheck::conditions($receiver['conditions'] ?? null), $receiverLabel)];
        }

        foreach ($form->getMailSettings()->customerMail()->textBlocks() as $index => $block) {
            $problems = [...$problems, ...new ConditionReferenceCheck($fields)->problems(ConditionReferenceCheck::conditions($block['conditions'] ?? null), \sprintf('extra customer text %d', $index + 1))];
        }

        if ($form->getMailSettings()->adminMail()->mode()->mailsTheOrganisation() && $form->getMailSettings()->adminMail()->receivers() === []) {
            $problems[] = 'The mail to us is enabled, but there are no receivers.';
        }

        if (! $form->getMailSettings()->customerMail()->isDisabled() && ($form->getMailSettings()->customerMail()->toField() ?? '') === '') {
            $problems[] = 'The mail to the customer is enabled, but no e-mail field is chosen to send it to.';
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
        return $this->scanSteps($form, $this->fieldIndex($form));
    }

    /**
     * @param array<string, array<string, array{options: list<string>|null}>> $fields
     *
     * @return list<string>
     */
    private function scanSteps(FormInterface $form, array $fields): array
    {
        $problems = [];
        $roles = [];

        foreach ($form->formSteps()->ordered() as $step) {
            $stepLabel = \sprintf('step "%s"', $step->getTitle());
            $problems = [...$problems, ...new ConditionReferenceCheck($fields)->problems($step->getConditions(), $stepLabel)];
            if ($step->getStepFields() === []) {
                $problems[] = \sprintf('%s has no fields.', ucfirst($stepLabel));
            }
            foreach ($step->getStepFields() as $stepField) {
                $problems = [...$problems, ...$this->fieldProblems($stepField, $stepLabel, $fields, $roles)];
            }
        }

        return $problems;
    }

    /**
     * @param array<string, array<string, array{options: list<string>|null}>> $fields
     * @param array<string, string> $roles labels of the fields that already hold a role, by role
     *
     * @return list<string>
     */
    private function fieldProblems(StepField $stepField, string $stepLabel, array $fields, array &$roles): array
    {
        $field = $stepField->getField();
        $label = \sprintf('field "%s" in %s', $field->getLabel() ?: $field->getName(), $stepLabel);
        if (! $this->fieldTypes->has($field->getType())) {
            return [\sprintf('%s has the unknown type "%s".', ucfirst($label), $field->getType())];
        }

        $config = $field->getConfig();
        $problems = trim($field->getLabel()) === '' ? [\sprintf('%s has no label.', ucfirst($label))] : [];
        $problems = [...$problems, ...$this->roleProblems($config['role'] ?? null, $field->getType(), $label, $roles)];
        $source = $field->getOptionSource();
        if ($source !== null && ! $this->optionSources->has($source)) {
            $problems[] = \sprintf('%s takes its options from a list that no longer exists, so it offers no options.', ucfirst($label));
        }
        $problems = [...$problems, ...new ConditionReferenceCheck($fields)->visibility($stepField->getConditions(), $stepField->isRequired(), $label)];

        foreach (\is_array($config['options'] ?? null) ? $config['options'] : [] as $option) {
            if (\is_array($option)) {
                $optionLabel = \sprintf('option "%s" of %s', \is_scalar($option['label'] ?? null) ? $option['label'] : '?', $label);
                $problems = [...$problems, ...new ConditionReferenceCheck($fields)->problems(ConditionReferenceCheck::conditions($option['conditions'] ?? null), $optionLabel)];
            }
        }

        return [...$problems, ...$this->rowProblems($field->getType(), $config, $fields, $label)];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, array<string, array{options: list<string>|null}>> $fields
     * @return list<string>
     */
    private function rowProblems(string $type, array $config, array $fields, string $label): array
    {
        $rowNames = [];
        foreach (\is_array($config['rowFields'] ?? null) ? $config['rowFields'] : [] as $row) {
            if (\is_array($row) && \is_string($row['name'] ?? null)) {
                $rowNames[$row['name']] = $row;
            }
        }
        $problems = $this->fieldTypes->get($type) instanceof RowContainerFieldTypeInterface && $rowNames === [] ? [\sprintf('%s has no fields to repeat.', ucfirst($label))] : [];

        foreach ($rowNames as $rowName => $row) {
            $rowLabel = \sprintf('row field "%s" of %s', $rowName, $label);
            if (($row['role'] ?? '') !== '') {
                $problems[] = \sprintf('%s is used for business or tax details, which a field inside a group cannot be.', ucfirst($rowLabel));
            }
            if (! \is_string($row['label'] ?? null) || trim($row['label']) === '') {
                $problems[] = \sprintf('%s has no label.', ucfirst($rowLabel));
            }
            $problems = [
                ...$problems,
                ...new ConditionReferenceCheck($fields)->visibility(ConditionReferenceCheck::conditions($row['conditions'] ?? null), ($row['required'] ?? false) === true, $rowLabel, array_keys($rowNames)),
            ];
        }

        return $problems;
    }

    /**
     * @param array<string, string> $roles labels of the fields that already hold a role, by role
     * @return list<string>
     */
    private function roleProblems(mixed $value, string $type, string $label, array &$roles): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $role = FieldRole::fromConfig($value);
        if ($role === null || ! \in_array($role, $this->fieldTypes->get($type)->getFieldRoles(), true)) {
            return [\sprintf('%s is used for details this kind of field cannot hold.', ucfirst($label))];
        }
        if (isset($roles[$role->value])) {
            return [\sprintf('%s and %s are both used for the same details; only one field can be.', ucfirst($roles[$role->value]), $label)];
        }
        $roles[$role->value] = $label;

        return [];
    }

    /**
     * Option values per field, or null for fields without a fixed list of options.
     *
     * @return array<string, array<string, array{options: list<string>|null}>>
     */
    private function fieldIndex(FormInterface $form): array
    {
        $index = [];
        foreach ($form->formSteps()->ordered() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $config = $stepField->getField()->getConfig();
                $options = null;
                $handler = $this->fieldTypes->has($stepField->getField()->getType()) ? $this->fieldTypes->get($stepField->getField()->getType()) : null;
                if ($handler instanceof FixedOptionsFieldTypeInterface) {
                    $options = $handler->getFixedOptionValues();
                }
                if (\is_array($config['options'] ?? null)) {
                    $options = [];
                    foreach ($config['options'] as $option) {
                        if (\is_array($option) && \is_scalar($option['value'] ?? null)) {
                            $options[] = (string) $option['value'];
                        }
                    }
                }
                $index[$step->getUuid()][$stepField->getField()->getName()] = [
                    'options' => $options,
                ];
            }
        }

        return $index;
    }
}
