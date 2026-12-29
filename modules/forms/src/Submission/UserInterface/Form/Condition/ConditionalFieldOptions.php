<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Form\Condition;

use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;

/**
 * @internal Form options for fields and options that have visibility rules.
 */
final readonly class ConditionalFieldOptions
{
    private const string REQUIRED_WHEN_SHOWN = 'data-hive-required-when-shown';

    public function __construct(
        private ConditionEvaluatorInterface $evaluator,
        private ConditionRowAttributes $attributes,
    ) {
    }

    /**
     * Hidden fields stay rendered so the condition controller can reveal them, but are unmapped and unvalidated. A
     * required one keeps its mark: once revealed, the visitor sees that it needs an answer.
     *
     * @param array<string, mixed> $fieldOptions
     * @param array<string, mixed> $config
     * @param array<string, array<string, mixed>> $visibleAnswers
     * @return array<string, mixed>
     */
    public function hidden(array $fieldOptions, array $config = [], string $ownStep = '', array $visibleAnswers = []): array
    {
        if (($fieldOptions['required'] ?? false) === true) {
            $fieldOptions['row_attr'] = [
                ...(\is_array($fieldOptions['row_attr'] ?? null) ? $fieldOptions['row_attr'] : []),
                self::REQUIRED_WHEN_SHOWN => '1',
            ];
            if (($fieldOptions['expanded'] ?? false) === true) {
                // Without it Symfony offers "None of these", which is no answer to this question.
                $fieldOptions['placeholder'] = false;
            }
        }

        return [
            ...$this->withOptionAttributes($fieldOptions, $this->attributes->forOptions($ownStep, $config, $visibleAnswers)),
            'mapped' => false,
            'required' => false,
            'constraints' => [],
        ];
    }

    /**
     * A submitted option whose rule is not met is rejected.
     *
     * @param array<string, mixed> $fieldOptions
     * @param array<string, mixed> $config
     * @param array<string, array<string, mixed>> $visibleAnswers answers embedded for the browser
     * @param \Closure(): array<string, array<string, mixed>> $answers answers at validation time
     * @return array<string, mixed>
     */
    public function withOptionRules(array $fieldOptions, array $config, string $ownStep, array $visibleAnswers, \Closure $answers): array
    {
        $optionAttributes = $this->attributes->forOptions($ownStep, $config, $visibleAnswers);
        if ($optionAttributes === []) {
            return $fieldOptions;
        }

        $fieldOptions = $this->withOptionAttributes($fieldOptions, $optionAttributes);
        $fieldOptions['constraints'] = [
            ...(\is_array($fieldOptions['constraints'] ?? null) ? $fieldOptions['constraints'] : []),
            new Callback(function (mixed $value, ExecutionContextInterface $context) use ($config, $answers): void {
                if (self::choosesAny($value, $this->evaluator->hiddenOptionValues($config, $answers()))) {
                    $context->buildViolation('yiggle_hive.submission.validation.option_unavailable')
                        ->setTranslationDomain('yiggle_hive')
                        ->addViolation();
                }
            }),
        ];

        return $fieldOptions;
    }

    /**
     * @param array<string, mixed> $fieldOptions
     * @param array<string, array<string, string>> $optionAttributes
     * @return array<string, mixed>
     */
    private function withOptionAttributes(array $fieldOptions, array $optionAttributes): array
    {
        if ($optionAttributes !== []) {
            $fieldOptions['choice_attr'] = static fn (mixed $choice, mixed $key, mixed $value): array => $optionAttributes[(string) $value] ?? [];
        }

        return $fieldOptions;
    }

    /**
     * @param list<string> $values
     */
    private static function choosesAny(mixed $chosen, array $values): bool
    {
        $isAmong = array_fill_keys($values, true);
        foreach (\is_array($chosen) ? $chosen : [$chosen] as $item) {
            if (\is_scalar($item) && isset($isAmong[(string) $item])) {
                return true;
            }
        }

        return false;
    }
}
