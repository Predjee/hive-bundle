<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Results;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Form\Domain\FieldType\RatingScale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAnswerSourceInterface;
use Yiggle\Hive\Submission\Application\Export\ExportFilterQuestions;

/**
 * What everybody answered, added up per question. What was cancelled or not paid yet does not count.
 *
 * @internal
 * @phpstan-import-type FilterField from ExportFilterQuestions
 * @phpstan-type Question array{key: string, step: string, label: string, answered: int, bars: list<array{label: string, count: int}>, numbers: array{average: float, lowest: float, highest: float}|null, recommendation: int|null, texts: list<string>}
 */
final readonly class AnswerResults
{
    private const array CHOICES = [FieldValueKind::Options->value, FieldValueKind::YesNo->value];

    public function __construct(
        private ExportFilterQuestions $questions,
        private SubmissionAnswerSourceInterface $answers,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $from null for all of them
     *
     * @return array{submissions: int, questions: list<Question>}
     */
    public function of(FormInterface $form, ?\DateTimeImmutable $from, string $locale): array
    {
        $questions = $this->questions->of($form, $locale);
        $tallies = array_map(self::tally(...), $questions);
        $submissions = 0;
        foreach ($this->answers->iterateSentAnswers($form->getUuid(), $from) as $answers) {
            ++$submissions;
            foreach ($questions as $key => $question) {
                foreach (self::answersTo($question, $answers) as $answer) {
                    $tallies[$key]->add($answer);
                }
            }
        }

        return [
            'submissions' => $submissions,
            'questions' => array_values(array_map(fn (array $question): array => $this->result($question, $tallies[$question['key']], $locale), $questions)),
        ];
    }

    /**
     * @param FilterField $question
     */
    private static function tally(array $question): QuestionTally
    {
        return new QuestionTally(
            \in_array($question['values'], [...self::CHOICES, FieldValueKind::Number->value], true),
            $question['type'] === CoreFieldType::TEXTAREA,
        );
    }

    /**
     * One, or one per entry of its repeatable group.
     *
     * @param FilterField          $question
     * @param array<string, mixed> $answers
     *
     * @return list<mixed>
     */
    private static function answersTo(array $question, array $answers): array
    {
        $step = \is_array($answers[$question['step']] ?? null) ? $answers[$question['step']] : [];
        if ($question['group'] === null) {
            return [$step[$question['field']] ?? null];
        }
        $rows = \is_array($step[$question['group']] ?? null) ? $step[$question['group']] : [];

        return array_values(array_map(static fn (mixed $row): mixed => \is_array($row) ? $row[$question['field']] ?? null : null, $rows));
    }

    /**
     * @param FilterField $question
     *
     * @return Question
     */
    private function result(array $question, QuestionTally $tally, string $locale): array
    {
        $options = array_map(fn (array $option): array => $this->labelled($option, $locale), $question['options']);
        $isNumber = $question['values'] === FieldValueKind::Number->value;

        return [
            'key' => $question['key'],
            'step' => $question['stepTitle'],
            'label' => $question['label'],
            'answered' => $tally->answered(),
            'bars' => $options === [] ? [] : $tally->bars($options),
            'numbers' => $isNumber ? $tally->numbers() : null,
            'recommendation' => self::asksRecommendation($question) ? $tally->recommendation() : null,
            'texts' => $tally->texts(),
        ];
    }

    /**
     * @param FilterField $question
     */
    private static function asksRecommendation(array $question): bool
    {
        return $question['type'] === CoreFieldType::RATING && \count($question['options']) === \count(RatingScale::Recommend->values());
    }

    /**
     * @param array{value: string, label: string} $option yes and no have no label of their own
     *
     * @return array{value: string, label: string}
     */
    private function labelled(array $option, string $locale): array
    {
        if ($option['label'] === '') {
            $option['label'] = $this->translator->trans('yiggle_hive.form.condition.' . ($option['value'] === '1' ? 'yes' : 'no'), [], 'admin', $locale);
        }

        return $option;
    }
}
