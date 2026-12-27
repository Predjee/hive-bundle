<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormConfigInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\UserInterface\Form\Condition\ConditionalFieldOptions;
use Yiggle\Hive\Submission\UserInterface\Form\Condition\ConditionContext;
use Yiggle\Hive\Submission\UserInterface\Form\Condition\ConditionRowAttributes;

/**
 * @extends AbstractType<mixed>
 *
 * @api
 */
final class DynamicStepType extends AbstractType
{
    /**
     * @internal
     */
    public function __construct(
        private readonly WebsiteFieldOptions $websiteFields,
        private readonly ConditionEvaluatorInterface $conditionEvaluator,
        private readonly ConditionRowAttributes $conditionRowAttributes,
        private readonly ConditionalFieldOptions $conditionalFieldOptions,
        private readonly StepRequestAnswers $requestAnswers,
        private readonly FullOptionChoices $fullOptions = new FullOptionChoices(),
    ) {
    }

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $step = $options['step'];
        $step instanceof Step || throw new \LogicException('The "step" option holds a step.');

        $savedAnswers = $this->requestAnswers->saved($step) + [
            $step->getUuid() => [],
        ];
        $visibility = $this->conditionEvaluator->visibleFields($step->getForm(), $savedAnswers);
        $context = new ConditionContext($visibility->filter($savedAnswers));
        [$suggested, $enforced] = $this->requestAnswers->prefilled($step);
        $fullOptions = $this->fullOptions->of($step);

        $definitions = [];
        foreach ($this->orderedStepFields($step) as $stepField) {
            $name = $stepField->getField()->getName();
            [$type, $fieldOptions] = $this->baseOptions($step, $stepField, $suggested, $enforced, $savedAnswers);
            $fieldOptions = $this->fullOptions->labelAndRefuse($fieldOptions, $fullOptions[$name] ?? []);
            if (is_a($type, RepeatableGroupType::class, true)) {
                $fieldOptions['full_options'] = $this->fullOptions->inRows($fullOptions, $name);
            }
            $definitions[$name] = [$type, $fieldOptions, $stepField];

            $hidden = ! $visibility->isVisible($step->getUuid(), $name);
            $builder->add($name, $type, $this->fullOptions->disable($this->fieldOptions($step, $stepField, $type, $fieldOptions, $context, $hidden), $fullOptions[$name] ?? []));
        }

        $this->addRules($builder, $step, $definitions, $context, $enforced, $fullOptions);
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('step');
        $resolver->setDefaults([
            'data_class' => null,
        ]);
    }

    /**
     * Host templates and the website scripts rely on this name.
     */
    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_step';
    }

    /**
     * The rules run again on the posted answers; a field they hide is not mapped back.
     *
     * @param FormBuilderInterface<mixed> $builder
     * @param array<string, array{class-string<FormTypeInterface<mixed>>, array<string, mixed>, StepField}> $definitions
     * @param array<string, mixed> $enforced
     * @param array<string, list<string>> $fullOptions
     */
    private function addRules(FormBuilderInterface $builder, Step $step, array $definitions, ConditionContext $context, array $enforced, array $fullOptions): void
    {
        $hiddenOnSubmit = [];
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($step, $definitions, $context, $enforced, $fullOptions, &$hiddenOnSubmit): void {
            $hiddenOnSubmit = $this->applyRules($event, $step, $definitions, $context, $enforced, $fullOptions);
        });
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event) use ($enforced, &$hiddenOnSubmit): void {
            $data = $event->getData();
            if (\is_array($data)) {
                // Symfony does not map disabled fields back, so the enforced values are written here.
                $data = array_replace($data, $enforced);
                foreach ($hiddenOnSubmit as $name) {
                    unset($data[$name]);
                }
                $event->setData($data);
            }
        });
    }

    /**
     * Before the visibility rules; a link value is enforced (locked) or suggested (only while the step has no saved
     * answer).
     *
     * @param array<string, mixed> $suggested
     * @param array<string, mixed> $enforced
     * @param array<string, mixed> $savedAnswers
     * @return array{class-string<FormTypeInterface<mixed>>, array<string, mixed>}
     */
    private function baseOptions(Step $step, StepField $stepField, array $suggested, array $enforced, array $savedAnswers): array
    {
        $name = $stepField->getField()->getName();
        [$type, $options] = $this->websiteFields->ofStepField($stepField);

        $saved = $savedAnswers[$step->getUuid()] ?? [];
        if (\array_key_exists($name, $enforced)) {
            $options['data'] = $enforced[$name];
            $options['disabled'] = true;
        } elseif (\array_key_exists($name, $suggested) && ! (\is_array($saved) && \array_key_exists($name, $saved))) {
            $options['data'] = $suggested[$name];
        }

        return [$type, $options];
    }

    /**
     * A hidden field loses its answer.
     *
     * @param array<string, array{class-string<FormTypeInterface<mixed>>, array<string, mixed>, StepField}> $definitions
     * @param array<string, mixed> $enforced
     * @param array<string, list<string>> $fullOptions
     * @return list<string> the names of the hidden fields
     */
    private function applyRules(FormEvent $event, Step $step, array $definitions, ConditionContext $context, array $enforced, array $fullOptions): array
    {
        $data = $event->getData();
        // Disabled fields are not posted; their enforced value still drives the conditions.
        $data = array_replace(\is_array($data) ? $data : [], $enforced);

        $form = $event->getForm();
        $answers = $this->requestAnswers->saved($step);
        $answers[$step->getUuid()] = $this->normalizedAnswers($form, $data);
        $visibility = $this->conditionEvaluator->visibleFields($step->getForm(), $answers);
        $context->answers = $visibility->filter($answers);

        $hidden = [];
        foreach ($definitions as $name => [$type, $fieldOptions, $stepField]) {
            $isHidden = ! $visibility->isVisible($step->getUuid(), $name);
            if ($isHidden) {
                $hidden[] = $name;
                unset($data[$name]);
            }

            $form->remove($name);
            $form->add($name, $type, $this->fullOptions->disable($this->fieldOptions($step, $stepField, $type, $fieldOptions, $context, $isHidden), $fullOptions[$name] ?? []));
        }
        $event->setData($data);

        return $hidden;
    }

    /**
     * @param array<string, mixed> $fieldOptions
     * @return array<string, mixed>
     */
    private function fieldOptions(Step $step, StepField $stepField, string $type, array $fieldOptions, ConditionContext $context, bool $hidden): array
    {
        $field = $stepField->getField();
        $fieldOptions = $this->websiteFields->calculated($field->getType(), $fieldOptions, $context->answers, $context->answers[$step->getUuid()][$field->getName()] ?? null);
        $rowAttr = $fieldOptions['row_attr'] ?? [];
        $fieldOptions['row_attr'] = array_replace(\is_array($rowAttr) ? $rowAttr : [], $this->conditionRowAttributes->build($step->getUuid(), $stepField, $context->answers, $hidden));

        if (is_a($type, RepeatableGroupType::class, true)) {
            $fieldOptions['condition_context'] = $context;
            $fieldOptions['condition_step'] = $step->getUuid();
        }

        if ($hidden) {
            return $this->conditionalFieldOptions->hidden($fieldOptions, $field->getConfig(), $step->getUuid(), $context->answers);
        }

        return $this->conditionalFieldOptions->withOptionRules(
            $fieldOptions,
            $field->getConfig(),
            $step->getUuid(),
            $context->answers,
            static fn (): array => $context->answers,
        );
    }

    /**
     * @return list<StepField>
     */
    private function orderedStepFields(Step $step): array
    {
        $stepFields = $step->getStepFields();
        $stepFields = array_filter($stepFields, fn (StepField $stepField): bool => $this->websiteFields->knows($stepField) && ! self::offersNothing($stepField));
        usort($stepFields, static fn (StepField $a, StepField $b): int => $a->getPosition() <=> $b->getPosition());

        return $stepFields;
    }

    /**
     * A choice whose option source has nothing to choose from would only be in the way.
     */
    private static function offersNothing(StepField $stepField): bool
    {
        $field = $stepField->getField();

        return $field->getOptionSource() !== null && ! array_any(FieldConfig::of($field->getConfig())->options(), static fn (array $option): bool => $option['offered']);
    }

    /**
     * @param FormInterface<mixed> $form
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalizedAnswers(FormInterface $form, array $data): array
    {
        $answers = [];
        foreach ($form as $name => $field) {
            $value = $data[$name] ?? null;
            $config = $field->getConfig();
            if (\is_string($value) && $config->getOption('trim', false)) {
                $value = trim($value);
            }
            $answers[$name] = self::reverseTransformed($config, $value);
        }

        return $answers;
    }

    /**
     * The value as the field's model holds it; null for a value its transformers refuse.
     *
     * @param FormConfigInterface<mixed> $config
     */
    private static function reverseTransformed(FormConfigInterface $config, mixed $value): mixed
    {
        try {
            foreach ([...array_reverse($config->getViewTransformers()), ...array_reverse($config->getModelTransformers())] as $transformer) {
                $value = $transformer->reverseTransform($value);
            }

            return $value;
        } catch (TransformationFailedException) {
            return null;
        }
    }
}
