<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Condition\VisibilityMap;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The answers of a submission as the editor reads them, per step, against the questions it was answered against.
 *
 * @internal
 * @phpstan-type Answer array{label: string, value: string, rows?: list<list<array{label: string, value: string}>>}
 */
final readonly class SubmissionAnswerDisplay
{
    public function __construct(
        private FieldValueMapper $values,
        private ConditionEvaluatorInterface $conditions,
        private FieldTypeRegistryInterface $fieldTypes,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Only the answers to the fields the person saw.
     *
     * @return list<array{title: string, answers: list<Answer>}>
     */
    public function of(SubmissionInterface $submission, string $locale): array
    {
        $form = $submission->answeredForm();
        $data = $submission->getData();

        return $this->steps($form, $this->conditions->visibleFields($form, $data), $data, $locale);
    }

    /**
     * Without display-only fields and steps without answers.
     *
     * @param array<string, array<string, mixed>> $data
     * @return list<array{title: string, answers: list<Answer>}>
     */
    private function steps(FormInterface $form, VisibilityMap $visibility, array $data, string $locale): array
    {
        $visible = $visibility->filter($data);
        $steps = [];
        foreach ($form->formSteps()->ordered() as $step) {
            $answers = array_map(
                fn (StepField $asked): array => $this->answer($asked->getField(), $visible[$step->getUuid()][$asked->getField()->getName()] ?? null, $locale),
                array_values(array_filter([...$step->getStepFields()], fn (StepField $asked): bool => $this->takesAnswers($asked->getField()) && $visibility->isVisible($step->getUuid(), $asked->getField()->getName()))),
            );
            if ($answers !== []) {
                $steps[] = [
                    'title' => $step->getTitle(),
                    'answers' => $answers,
                ];
            }
        }

        return $steps;
    }

    private function takesAnswers(Field $field): bool
    {
        return $this->fieldTypes->takesAnswers($field->getType());
    }

    /**
     * @return Answer
     */
    private function answer(Field $field, mixed $answer, string $locale): array
    {
        $value = $this->values->map($field, $answer);
        $label = $field->getLabel() ?: $field->getName();
        $rows = $this->rows($field, $value, $locale);
        if ($rows === null) {
            return [
                'label' => $label,
                'value' => $this->display($value, $locale),
            ];
        }

        return [
            'label' => $label,
            'value' => $rows === [] ? '–' : (string) \count($rows),
            'rows' => $rows,
        ];
    }

    /**
     * Null for any other field.
     *
     * @return list<list<array{label: string, value: string}>>|null
     */
    private function rows(Field $field, mixed $value, string $locale): ?array
    {
        if (($field->getConfig()['rowFields'] ?? []) === []) {
            return null;
        }
        if (! \is_array($value) || ! array_is_list($value)) {
            return [];
        }

        $rows = [];
        foreach ($value as $entry) {
            $fields = $this->rowFields(\is_array($entry) ? $entry : [], $locale);
            if ($fields !== []) {
                $rows[] = $fields;
            }
        }

        return $rows;
    }

    /**
     * @param array<mixed> $entry
     * @return list<array{label: string, value: string}> the answered fields of one row
     */
    private function rowFields(array $entry, string $locale): array
    {
        $fields = [];
        foreach ($entry as $item) {
            if (! \is_array($item) || ! \is_string($item['label'] ?? null)) {
                continue;
            }
            $text = $this->display($item['value'] ?? null, $locale);
            if ($text !== '–') {
                $fields[] = [
                    'label' => $item['label'],
                    'value' => $text,
                ];
            }
        }

        return $fields;
    }

    private function display(mixed $value, string $locale): string
    {
        return match (true) {
            $value === null, $value === '', $value === [] => '–',
            $value instanceof \DateTimeInterface => SiteClock::dayText($value, $locale),
            $value instanceof TranslatableInterface => $value->trans($this->translator, $locale),
            \is_bool($value) => $this->translator->trans($value ? 'yiggle_hive.form.value.yes' : 'yiggle_hive.form.value.no', [], 'yiggle_hive', $locale),
            \is_array($value) => $this->displayList($value, $locale),
            \is_scalar($value), $value instanceof \Stringable => (string) $value,
            default => '–',
        };
    }

    /**
     * Named parts as "name: text", nested lists in brackets; a plain list joined by commas, anything else by semicolons.
     *
     * @param array<mixed> $value
     */
    private function displayList(array $value, string $locale): string
    {
        $parts = [];
        $nested = false;
        foreach ($value as $key => $item) {
            $text = $this->display($item, $locale);
            if (\is_array($item)) {
                $text = '(' . $text . ')';
                $nested = true;
            }
            $parts[] = \is_string($key) ? $key . ': ' . $text : $text;
        }

        return implode(array_is_list($value) && ! $nested ? ', ' : '; ', $parts);
    }
}
