<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Application\Validation\InvalidFormDefinition;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;

/**
 * A step field keeps its uuid when the editor moves it to another step, so removed step fields are deleted explicitly;
 * removed steps go through orphan removal.
 *
 * @internal
 */
final readonly class FormStructureSynchronizer
{
    public function __construct(
        private FormRepositoryInterface $forms,
        private StepFieldRemoverInterface $stepFields,
        private FormStructureRules $rules,
        private AdminConditionParser $conditions = new AdminConditionParser(),
        private OptionSourceRegistry $optionSources = new OptionSourceRegistry(),
    ) {
    }

    /**
     * @param list<StepInput> $stepInputs
     */
    public function sync(FormInterface $form, array $stepInputs): void
    {
        $this->rules->assertInput($stepInputs);

        $existingByUuid = [];
        $existingFields = [];
        foreach ($form->getSteps() as $existingStep) {
            $existingByUuid[$existingStep->getUuid()] = $existingStep;
            foreach ($existingStep->getStepFields() as $existingSf) {
                $existingFields[$existingSf->getUuid()] = $existingSf;
            }
        }
        $keptFields = [];

        $keep = [];

        foreach ($stepInputs as $index => $stepInput) {
            $keep[$this->syncStep($form, $stepInput, $index, $existingByUuid, $existingFields, $keptFields)] = true;
        }

        $this->removeDropped($form, $existingFields, $keep, $keptFields);

        $this->rules->assertKindRules($form);
        $this->rules->assertFieldCapabilities($form);
    }

    /**
     * @param array<string, Step> $existingByUuid
     * @param array<string, StepField> $existingFields
     * @param array<string, true> $keptFields
     *
     * @return string the step's uuid
     */
    private function syncStep(FormInterface $form, StepInput $stepInput, int $index, array $existingByUuid, array $existingFields, array &$keptFields): string
    {
        $stepUuid = $this->ensureUuid($stepInput->id);

        try {
            $step = $existingByUuid[$stepUuid] ?? $this->createStep($stepUuid);
            $step->retitle($stepInput->title);
            $step->placeAt($index);
            $step->instruct($stepInput->stepInstruction);
            $step->showWhen($this->conditions->parse($stepInput->conditions, $stepInput->title));
            $this->syncFields($form, $step, array_values($stepInput->fields), $existingFields, $keptFields);
        } catch (InvalidFormDefinition $exception) {
            throw $exception->at($stepUuid);
        }

        if (! isset($existingByUuid[$stepUuid])) {
            $form->formSteps()->add($step);
        }

        return $stepUuid;
    }

    /**
     * @param array<string, StepField> $existingFields
     * @param array<string, true> $keptSteps
     * @param array<string, true> $keptFields
     */
    private function removeDropped(FormInterface $form, array $existingFields, array $keptSteps, array $keptFields): void
    {
        foreach ($existingFields as $uuid => $existingSf) {
            if (! isset($keptFields[$uuid])) {
                $existingSf->getStep()->removeStepField($existingSf);
                $this->stepFields->remove($existingSf);
            }
        }

        foreach ($form->getSteps() as $existingStep) {
            if (! isset($keptSteps[$existingStep->getUuid()])) {
                $form->formSteps()->remove($existingStep);
            }
        }
    }

    /**
     * So conditions can reference steps that are not saved yet.
     */
    private function createStep(string $uuid): Step
    {
        if ($this->forms->isStepIdInUse($uuid)) {
            throw new InvalidFormDefinition(sprintf('Step id "%s" is already used by another form.', $uuid));
        }

        return new Step($uuid);
    }

    private function ensureUuid(?string $id): string
    {
        return ($id !== null && $id !== '') ? $id : Uuid::v7()->toRfc4122();
    }

    /**
     * @param list<StepFieldInput> $fieldInputs
     * @param array<string, StepField> $existingFields the step fields of the whole form, by uuid
     * @param array<string, true> $keptFields the uuids used so far in this save
     */
    private function syncFields(FormInterface $form, Step $step, array $fieldInputs, array $existingFields, array &$keptFields): void
    {
        foreach ($fieldInputs as $index => $fieldInput) {
            $sfUuid = $this->ensureUuid($fieldInput->id);
            // A copied block carries the id of its original; the copy becomes a field of its own.
            if (isset($keptFields[$sfUuid])) {
                $sfUuid = $this->ensureUuid(null);
            }
            $sf = $this->stepFieldFor($step, $sfUuid, $existingFields);

            try {
                $this->applyField($sf->getField(), $fieldInput, $form);
                $sf->showWhen($this->conditions->parse($fieldInput->conditions, $fieldInput->displayName()));
            } catch (InvalidFormDefinition $exception) {
                throw $exception->at($step->getUuid(), $fieldInput->id);
            }
            $sf->placeAt($index);
            self::applySettings($sf, $fieldInput->settings);

            $keptFields[$sfUuid] = true;
        }
    }

    /**
     * @param array<string, StepField> $existingFields
     */
    private function stepFieldFor(Step $step, string $uuid, array $existingFields): StepField
    {
        $stepField = $existingFields[$uuid] ?? null;
        if ($stepField !== null) {
            $stepField->moveTo($step);

            return $stepField;
        }

        $stepField = new StepField($step, new Field(), $uuid);
        $step->addStepField($stepField);

        return $stepField;
    }

    private function applyField(Field $field, StepFieldInput $input, FormInterface $form): void
    {
        $field->rename($input->field->name);
        $field->relabel($input->field->label);
        $field->changeType($input->field->type);
        $field->configure($this->conditions->configWithConditions($input->field->rawConfig, $input->displayName()));

        $this->optionSources->applyTo($field, $form);
    }

    private static function applySettings(StepField $stepField, StepFieldSettingsInput $settings): void
    {
        $stepField->resize($settings->width);
        $stepField->makeRequired($settings->required);
        $stepField->includeInAdminMail($settings->includeInAdminMail ?? false);
        $stepField->includeInCustomerMail($settings->includeInCustomerMail ?? false);
    }
}
