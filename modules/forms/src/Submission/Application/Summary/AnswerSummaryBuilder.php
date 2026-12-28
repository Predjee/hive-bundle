<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Summary;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionEvaluatorInterface;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\FieldType\KnownAnswerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Submission\Application\FieldValue\FieldValueMapper;
use Yiggle\Hive\Submission\Domain\Answer\Answer;
use Yiggle\Hive\Submission\Domain\Answer\Answers;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * With the display values the confirmation mail uses. Empty or hidden questions, a box that was not ticked, the consent somebody gave a
 * moment ago, display-only fields, what the site knew by itself and steps without answers are left out.
 *
 * @internal
 */
final readonly class AnswerSummaryBuilder
{
    public function __construct(
        private FieldTypeRegistryInterface $fieldTypes,
        private ConditionEvaluatorInterface $conditions,
        private FieldValueMapper $values,
        private TranslatorInterface $translator,
    ) {
    }

    public function ofSubmission(SubmissionInterface $submission): AnswerSummary
    {
        $data = $submission->getData();

        return $this->summarise($submission->getDefinition(), $this->conditions->visibleFields($submission->answeredForm(), $data)->filter($data));
    }

    /**
     * Such as those of an editor's preview.
     *
     * @param array<string, mixed> $data answers by step uuid and field name
     */
    public function ofForm(FormInterface $form, array $data): AnswerSummary
    {
        return $this->summarise(FormDefinition::of($form), $this->conditions->visibleFields($form, $data)->filter($data));
    }

    /**
     * @param array<string, mixed> $visibleData
     */
    private function summarise(FormDefinition $definition, array $visibleData): AnswerSummary
    {
        $questionsByStep = [];
        foreach (Answers::of($definition, $visibleData, $this->isAsked(...)) as $answer) {
            $question = $this->question($answer);
            if ($question !== null) {
                $questionsByStep[$answer->stepUuid][] = $question;
            }
        }

        $steps = [];
        foreach ($definition->steps as $step) {
            if (isset($questionsByStep[$step->uuid])) {
                $steps[] = new AnsweredStep($step->title, $questionsByStep[$step->uuid]);
            }
        }

        return new AnswerSummary($steps);
    }

    private static function isWorthReading(Answer $answer): bool
    {
        return $answer->isGiven() && $answer->value !== false && $answer->field->type !== CoreFieldType::CONSENT;
    }

    private function isAsked(string $type): bool
    {
        return $this->fieldTypes->takesAnswers($type) && ! ($this->fieldTypes->has($type) && $this->fieldTypes->get($type) instanceof KnownAnswerFieldTypeInterface);
    }

    private function question(Answer $answer): ?AnsweredQuestion
    {
        if (! self::isWorthReading($answer)) {
            return null;
        }
        $label = $answer->field->label ?: $answer->field->name;
        $display = $this->values->mapAnswer($answer);

        if (self::isGroup($display)) {
            $entries = array_values(array_filter(array_map($this->entry(...), $display)));

            return $entries === [] ? null : AnsweredQuestion::group($label, $entries);
        }

        $text = $this->text($display);

        return $text === '' ? null : AnsweredQuestion::answer($label, $text);
    }

    /**
     * @param list<mixed> $entry the row's questions, each with "label" and "value"
     *
     * @return list<AnsweredQuestion>
     */
    private function entry(array $entry): array
    {
        $questions = [];
        foreach (array_filter($entry, \is_array(...)) as $rowField) {
            $text = $this->text($rowField['value'] ?? null);
            if ($text !== '') {
                $questions[] = AnsweredQuestion::answer(\is_scalar($rowField['label'] ?? null) ? (string) $rowField['label'] : '', $text);
            }
        }

        return $questions;
    }

    /**
     * @phpstan-assert-if-true list<list<mixed>> $display
     */
    private static function isGroup(mixed $display): bool
    {
        return \is_array($display) && $display !== [] && array_is_list($display)
            && array_all($display, static fn (mixed $entry): bool => \is_array($entry) && array_is_list($entry));
    }

    private function text(mixed $value): string
    {
        return trim(match (true) {
            $value instanceof TranslatableInterface => $value->trans($this->translator),
            $value instanceof \DateTimeInterface => SiteClock::dayText($value, $this->translator->getLocale()),
            \is_bool($value) => $this->translator->trans($value ? 'yiggle_hive.form.value.yes' : 'yiggle_hive.form.value.no', [], 'yiggle_hive'),
            \is_array($value) => Joined::with(', ', array_map($this->text(...), $value)),
            \is_scalar($value), $value instanceof \Stringable => (string) $value,
            default => '',
        });
    }
}
