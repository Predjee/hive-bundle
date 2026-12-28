<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application\Answers;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Application\Answers\TypedAnswer;
use Yiggle\Hive\Submission\Application\Answers\TypedAnswers;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\AnswerNotCorrected;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;

/**
 * Another runner takes the place, a day before the race.
 */
final class TypedAnswersTest extends TestCase
{
    public function testWhatWasTypedCanBeCorrectedAlsoInARowAndWhatWasChosenCannot(): void
    {
        $submission = $this->submission([
            'team' => 'The Hares',
            'distance' => '10',
            'runners' => [
                [
                    'name' => 'Jan',
                    'size' => 'M',
                ],
                [
                    'name' => 'Anna',
                    'size' => 'S',
                ],
            ],
        ]);
        $typed = TypedAnswers::of($submission);
        self::assertSame([
            'step::team' => ['Team', 'The Hares'],
            'step::runners::0::name' => ['Runners 1 · Name', 'Jan'],
            'step::runners::1::name' => ['Runners 2 · Name', 'Anna'],
        ], array_combine(
            array_map(static fn (TypedAnswer $answer): string => $answer->key(), $typed->answers),
            array_map(static fn (TypedAnswer $answer): array => [$answer->label, $answer->value], $typed->answers),
        ));

        $corrected = $typed->correct($submission, [
            'step::runners::1::name' => ' Piet ',
            'step::distance' => '5',
            'step::runners::1::size' => 'XL',
            'elsewhere' => 'x',
        ]);
        self::assertSame([
            'team' => 'The Hares',
            'distance' => '10',
            'runners' => [
                [
                    'name' => 'Jan',
                    'size' => 'M',
                ],
                [
                    'name' => 'Piet',
                    'size' => 'S',
                ],
            ],
        ], $corrected['step']);
    }

    public function testARequiredAnswerCannotBeEmptied(): void
    {
        $submission = $this->submission([
            'team' => 'The Hares',
        ]);
        $this->expectExceptionObject(AnswerNotCorrected::empty('Team'));

        TypedAnswers::of($submission)->correct($submission, [
            'step::team' => ' ',
        ]);
    }

    public function testNothingIsLeftToCorrectOnceTheAnswersAreGone(): void
    {
        self::assertSame([], TypedAnswers::of($this->submission(null))->answers);
    }

    /**
     * @param array<string, mixed>|null $answers
     */
    private function submission(?array $answers): Submission
    {
        $form = new Form('form');
        $step = new Step('step');
        $form->formSteps()->add($step);
        foreach ([['team', 'Team', CoreFieldType::TEXT, []], ['distance', 'Distance', CoreFieldType::RADIO_WITH_PRICE, []], ['runners', 'Runners', CoreFieldType::REPEATABLE_GROUP, [
            'rowFields' => [
                [
                    'name' => 'name',
                    'label' => 'Name',
                    'type' => 'text',
                    'required' => true,
                ],
                [
                    'name' => 'size',
                    'label' => 'Size',
                    'type' => 'radio_with_price',
                ],
            ],
        ]]] as $position => [$name, $label, $type, $config]) {
            $field = new Field();
            $field->rename($name);
            $field->relabel($label);
            $field->changeType($type);
            $field->configure($config);
            $step->addStepField(new StepField($step, $field)->makeRequired(true)->placeAt($position));
        }
        $submission = new Submission($form, 'submission');
        if ($answers !== null) {
            $submission->recordAnswers([
                'step' => $answers,
            ], SearchText::none(), AnswerKeys::none());
        }

        return $submission;
    }
}
