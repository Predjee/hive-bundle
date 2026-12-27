<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionSet;
use Yiggle\Hive\Submission\UserInterface\Form\Condition\ConditionalFieldOptions;
use Yiggle\Hive\Submission\UserInterface\Form\Condition\ConditionContext;
use Yiggle\Hive\Submission\UserInterface\Form\Condition\ConditionRowAttributes;

/**
 * @extends AbstractType<mixed>
 *
 * @api
 */
final class RepeatableRowType extends AbstractType
{
    /**
     * @internal
     */
    public function __construct(
        private readonly WebsiteFieldOptions $websiteFields,
        private readonly ConditionEvaluatorInterface $evaluator,
        private readonly ConditionRowAttributes $attributes,
        private readonly ConditionalFieldOptions $fieldOptions,
        private readonly FullOptionChoices $fullOptions,
    ) {
    }

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $rowFieldConfigs = array_values(array_filter(\is_array($options['row_fields_config']) ? $options['row_fields_config'] : [], \is_array(...)));
        $full = $options['full_options'];
        $definitions = $this->addFields($builder, $rowFieldConfigs, $full, $options['condition_context'] instanceof ConditionContext ? $options['condition_context']->answers : []);

        $context = $options['condition_context'];
        $step = $options['condition_step'];
        if (! $context instanceof ConditionContext || ! \is_string($step) || ! $this->hasRules($rowFieldConfigs)) {
            return;
        }

        $hiddenOnSubmit = [];
        $builder->addEventListener(FormEvents::PRE_SET_DATA, function (FormEvent $event) use ($definitions, $rowFieldConfigs, $context, $step, $full, &$hiddenOnSubmit): void {
            $hiddenOnSubmit = $this->applyRules($event, false, $definitions, $rowFieldConfigs, $context, $step, $full);
        });
        $builder->addEventListener(FormEvents::PRE_SUBMIT, function (FormEvent $event) use ($definitions, $rowFieldConfigs, $context, $step, $full, &$hiddenOnSubmit): void {
            $hiddenOnSubmit = $this->applyRules($event, true, $definitions, $rowFieldConfigs, $context, $step, $full);
        });
        $builder->addEventListener(FormEvents::SUBMIT, static function (FormEvent $event) use (&$hiddenOnSubmit): void {
            $row = $event->getData();
            if (\is_array($row)) {
                $event->setData(array_diff_key($row, array_flip($hiddenOnSubmit)));
            }
        });
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('row_fields_config');

        $resolver->setDefaults([
            'translation_domain' => 'yiggle_hive',
            'data_class' => null,
            'required' => false,
            'compound' => true,
            'condition_context' => null,
            'condition_step' => null,
            'full_options' => [],
        ]);

        $resolver->setAllowedTypes('row_fields_config', 'array');
        $resolver->setAllowedTypes('full_options', 'array');
    }

    /**
     * Host templates and the website scripts rely on this name.
     */
    #[\Override]
    public function getBlockPrefix(): string
    {
        return 'hive_repeatable_row';
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     * @param list<array<string, mixed>> $rowFieldConfigs
     * @param array<string, list<string>> $full full option values per row field name
     * @param array<string, mixed> $answers those outside the row
     *
     * @return array<string, array{class-string<FormTypeInterface<mixed>>, array<string, mixed>, array<string, mixed>}> per field name its form type, options and config
     */
    private function addFields(FormBuilderInterface $builder, array $rowFieldConfigs, array $full, array $answers): array
    {
        $definitions = [];
        foreach ($rowFieldConfigs as $fieldConfig) {
            $field = $this->websiteFields->ofRowField($fieldConfig);
            if ($field === null) {
                continue;
            }
            $name = (string) ($fieldConfig['name'] ?? '');
            [$symfonyType, $opts] = $field;
            $opts = $this->fullOptions->labelAndRefuse($this->websiteFields->calculated((string) $fieldConfig['type'], $opts, $answers), $full[$name] ?? []);
            $definitions[$name] = [$symfonyType, $opts, $fieldConfig];
            $builder->add($name, $symfonyType, $this->fullOptions->disable($opts, $full[$name] ?? []));
        }

        return $definitions;
    }

    /**
     * A submitted hidden field loses its answer.
     *
     * @param array<string, array{class-string<FormTypeInterface<mixed>>, array<string, mixed>, array<string, mixed>}> $definitions
     * @param list<array<string, mixed>> $rowFieldConfigs
     * @param array<string, list<string>> $full full option values per row field name
     * @return list<string> the names of the hidden fields
     */
    private function applyRules(FormEvent $event, bool $submitted, array $definitions, array $rowFieldConfigs, ConditionContext $context, string $step, array $full): array
    {
        $row = \is_array($event->getData()) ? $event->getData() : [];
        $visible = $this->evaluator->visibleRowFields($rowFieldConfigs, $row, $context->answers);
        $rowAnswers = [];
        $hidden = [];
        foreach ($definitions as $name => [$type, $opts, $fieldConfig]) {
            $isHidden = ! ($visible[$name] ?? true);
            $answersHere = [
                ...$context->answers,
                ConditionFieldReference::CURRENT_ROW => $rowAnswers,
            ];
            if ($isHidden) {
                $hidden[] = $name;
            } else {
                $rowAnswers[$name] = $row[$name] ?? null;
            }

            $event->getForm()->remove($name);
            $event->getForm()->add($name, $type, $this->fullOptions->disable($this->ruledOptions($opts, $fieldConfig, $name, $context, $step, $isHidden, $answersHere), $full[$name] ?? []));
        }

        if ($submitted) {
            $event->setData(array_diff_key($row, array_flip($hidden)));
        }

        return $hidden;
    }

    /**
     * @param array<string, mixed> $opts
     * @param array<string, mixed> $fieldConfig
     * @param array<string, mixed> $answersHere the answers with the row's earlier fields
     * @return array<string, mixed>
     */
    private function ruledOptions(array $opts, array $fieldConfig, string $name, ConditionContext $context, string $step, bool $isHidden, array $answersHere): array
    {
        $rowAttr = $opts['row_attr'];
        $opts['row_attr'] = array_replace(\is_array($rowAttr) ? $rowAttr : [], $this->attributes->forRowField($step, $name, $this->conditionsOf($fieldConfig), $context->answers, $isHidden));

        return $isHidden
            ? $this->fieldOptions->hidden($opts, $fieldConfig, ConditionFieldReference::CURRENT_ROW, $context->answers)
            : $this->fieldOptions->withOptionRules($opts, $fieldConfig, ConditionFieldReference::CURRENT_ROW, $context->answers, static fn (): array => $answersHere);
    }

    /**
     * @param list<array<string, mixed>> $rowFieldConfigs
     */
    private function hasRules(array $rowFieldConfigs): bool
    {
        foreach ($rowFieldConfigs as $fieldConfig) {
            if ($this->conditionsOf($fieldConfig) !== null || self::hasOptionRules($fieldConfig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<mixed> $fieldConfig
     */
    private static function hasOptionRules(array $fieldConfig): bool
    {
        foreach (\is_array($fieldConfig['options'] ?? null) ? $fieldConfig['options'] : [] as $option) {
            if (\is_array($option) && ($option['conditions']['rules'] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $fieldConfig
     */
    private function conditionsOf(array $fieldConfig): ?ConditionSet
    {
        $data = $fieldConfig['conditions'] ?? null;
        if (! \is_array($data) || ($data['rules'] ?? []) === []) {
            return null;
        }

        try {
            return ConditionSet::fromArray($data);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
