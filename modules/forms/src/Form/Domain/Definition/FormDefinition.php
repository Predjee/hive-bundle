<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Definition;

use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;

/**
 * As a submission was answered against them.
 *
 * @api
 */
final readonly class FormDefinition
{
    public const int FORMAT = 1;

    /**
     * @param list<StepDefinition> $steps in order
     */
    public function __construct(
        public string $formUuid,
        public array $steps,
    ) {
    }

    public static function of(FormInterface $form): self
    {
        return new self($form->getUuid(), array_map(StepDefinition::of(...), $form->formSteps()->ordered()));
    }

    /**
     * The same steps and questions give the same hash.
     */
    public function hash(): string
    {
        return hash('sha256', json_encode($this->toArray(), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
    }

    /**
     * Whether visitors get the same questions. What an option source offers changes by itself and does not count, nor does
     * the order of the settings, which a database may change.
     *
     * @internal
     */
    public function asksTheSameAs(self $other): bool
    {
        return self::comparable($this->toArray()) === self::comparable($other->toArray());
    }

    /**
     * @return list<FieldDefinition>
     */
    public function fields(): array
    {
        return array_merge(...array_map(static fn (StepDefinition $step): array => $step->fields, $this->steps));
    }

    /**
     * @return array{format: int, formUuid: string, steps: list<array<string, mixed>>}
     */
    public function toArray(): array
    {
        return [
            'format' => self::FORMAT,
            'formUuid' => $this->formUuid,
            'steps' => array_map(static fn (StepDefinition $step): array => $step->toArray(), $this->steps),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $steps = [];
        foreach (\is_array($data['steps'] ?? null) ? $data['steps'] : [] as $step) {
            if (\is_array($step)) {
                $steps[] = StepDefinition::fromArray($step);
            }
        }

        return new self((string) ($data['formUuid'] ?? ''), $steps);
    }

    /**
     * An unmanaged copy for readers that walk a form, never to be saved.
     *
     * @internal
     */
    public function asForm(FormInterface $live): FormInterface
    {
        $form = new Form($live->getUuid(), $live->getKind());
        if ($live instanceof Form) {
            $form->copyOf($live);
        }
        if (trim($live->getTitle()) !== '') {
            $form->rename($live->getTitle());
        }
        $form->changeSubmissionSettings($live->getSubmissionSettings());
        $form->changeMailSettings($live->getMailSettings());
        $form->changeAvailability($live->getAvailabilitySettings());
        $form->changeCompletionMessages($live->getCompletionMessages());
        $form->renderAs($live->getRenderVariant());
        $form->connectWebhooks($live->getWebhooks());
        $live->isPublished() ? $form->publish() : $form->unpublish();

        foreach ($this->steps as $stepDefinition) {
            $form->formSteps()->add(self::stepOf($stepDefinition));
        }

        return $form;
    }

    /**
     * @param array<mixed> $values
     *
     * @return array<mixed>
     */
    private static function comparable(array $values): array
    {
        if (isset($values['optionSource'])) {
            unset($values['options']);
        }
        if (! array_is_list($values)) {
            ksort($values);
        }

        return array_map(static fn (mixed $value): mixed => \is_array($value) ? self::comparable($value) : $value, $values);
    }

    private static function stepOf(StepDefinition $definition): Step
    {
        $step = new Step($definition->uuid, $definition->kindStep);
        $step->retitle($definition->title)
            ->placeAt($definition->position)
            ->instruct($definition->instruction)
            ->showWhen(self::conditions($definition->conditions));
        foreach ($definition->fields as $position => $fieldDefinition) {
            $step->addStepField(self::stepFieldOf($step, $position, $fieldDefinition));
        }

        return $step;
    }

    /**
     * As they were offered when the definition was made.
     *
     * @return list<array<string, mixed>>
     */
    private static function optionsFrom(string $source, FieldDefinition $definition): array
    {
        $settings = array_find([$definition->config, ...FieldConfig::of($definition->config)->rowFields()], static fn (array $settings): bool => ($settings['optionSource'] ?? null) === $source);

        return FieldConfig::of($settings ?? [])->options();
    }

    private static function stepFieldOf(Step $step, int $position, FieldDefinition $definition): StepField
    {
        $field = new Field();
        $field->rename($definition->name)
            ->relabel($definition->label)
            ->changeType($definition->type)
            ->configure($definition->config);
        $field->useSourcedOptions(static fn (string $source): array => [
            'options' => self::optionsFrom($source, $definition),
        ]);
        $stepField = new StepField($step, $field, $definition->uuid);
        $stepField->placeAt($position)
            ->makeRequired($definition->required)
            ->resize($definition->width)
            ->includeInAdminMail($definition->includeInAdminMail)
            ->includeInCustomerMail($definition->includeInCustomerMail)
            ->chargeBasePrice($definition->basePrice)
            ->showWhen(self::conditions($definition->conditions));

        return $stepField;
    }

    /**
     * @param array<string, mixed>|null $data
     */
    private static function conditions(?array $data): ?ConditionSet
    {
        return $data !== null ? ConditionSet::fromArray($data) : null;
    }
}
