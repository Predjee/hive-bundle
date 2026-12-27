<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Export\ExportFilterQuestions;
use Yiggle\Hive\Submission\Application\Search\ChoiceAnswers;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;

/**
 * Only questions and options of that form are accepted, so nothing arbitrary reaches the query.
 *
 * @internal
 * @phpstan-type InboxQuestion array{key: string, label: string, stepTitle: string, options: list<array{value: string, label: string}>}
 */
final readonly class InboxAnswerFilters
{
    private const string DOMAIN = 'admin';

    public function __construct(
        private ExportFilterQuestions $exportFilters,
        private ChoiceAnswers $choices,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<InboxQuestion>
     */
    public function questions(FormInterface $form, string $locale): array
    {
        return array_values(array_map(fn (array $question): array => [
            ...$question,
            'options' => array_map(fn (array $option): array => [
                'value' => $option['value'],
                'label' => $option['label'] !== '' ? $option['label'] : $this->yesNoLabel($option['value'], $locale),
            ], $question['options']),
        ], $this->offered($form)));
    }

    /**
     * @param array<mixed> $chosen values by question key, as the inbox sends them
     *
     * @return array<string, non-empty-list<string>>
     *
     * @throws \InvalidArgumentException when a question or value is not one of the form
     */
    public function answersFrom(FormInterface $form, array $chosen): array
    {
        $questions = $this->offered($form);
        $answers = [];
        foreach ($chosen as $key => $values) {
            $question = $questions[$key] ?? throw new \InvalidArgumentException('Unknown question in the answer filter.');
            $picked = self::picked($question['options'], \is_array($values) ? $values : [$values]);
            if ($picked !== []) {
                $answers[(string) $key] = $picked;
            }
        }

        return $answers;
    }

    /**
     * @param list<array{value: string, label: string}> $options
     * @param array<mixed>                                $values
     *
     * @return list<string> each chosen value once
     */
    private static function picked(array $options, array $values): array
    {
        $offered = array_fill_keys(array_column($options, 'value'), true);
        $picked = [];
        foreach ($values as $value) {
            if (! \is_string($value) || ! isset($offered[$value])) {
                throw new \InvalidArgumentException('Unknown option in the answer filter.');
            }
            $picked[$value] = true;
        }

        return array_map(strval(...), array_keys($picked));
    }

    /**
     * @return array<string, InboxQuestion>
     */
    private function offered(FormInterface $form): array
    {
        $offered = [];
        foreach ($this->exportFilters->of($form) as $field) {
            if (! $this->choices->isChoice($field['type']) || $field['options'] === []) {
                continue;
            }
            $key = AnswerKeys::question($field['step'], $field['group'], $field['field']);
            $offered[$key] = [
                'key' => $key,
                'label' => $field['label'],
                'stepTitle' => $field['stepTitle'],
                'options' => $field['options'],
            ];
        }

        return $offered;
    }

    private function yesNoLabel(string $value, string $locale): string
    {
        return $this->translator->trans('yiggle_hive.form.condition.' . ($value === '1' ? 'yes' : 'no'), [], self::DOMAIN, $locale);
    }
}
