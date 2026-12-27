<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Submission;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class AnswerResultsFunctionalTest extends FunctionalTestCase
{
    private const string STEP = '0192e7a0-0000-7000-8000-00000000f001';

    private Form $form;

    protected function setUp(): void
    {
        parent::setUp();
        $this->form = new Form('0192e7a0-0000-7000-8000-00000000f000');
        $this->form->rename('Survey');
        $step = new Step(self::STEP);
        $step->retitle('Your visit');
        foreach ([
            'score' => ['rating', [
                'scale' => 'recommend',
            ]],
            'why' => ['textarea', []],
            'day' => ['choice_with_price', [
                'options' => [[
                    'value' => 'sat',
                    'label' => 'Saturday',
                ], [
                    'value' => 'sun',
                    'label' => 'Sunday',
                ]],
            ]],
        ] as $name => [$type, $config]) {
            $field = new Field('0192e7a0-0000-7000-8000-' . substr(md5($name), 0, 12));
            $field->rename($name);
            $field->relabel(ucfirst($name));
            $field->changeType($type);
            $field->configure($config);
            $step->addStepField(new StepField($step, $field));
        }
        $this->form->formSteps()->add($step);
        $this->em->persist($this->form);
        $this->sent(10, 'Great', 'sat');
        $this->sent(4, 'Too loud', 'sat');
        $this->sent(0, 'Never came', 'sun')->cancel();
        $this->em->flush();
    }

    public function testAnswersAreAddedUpPerQuestion(): void
    {
        $results = $this->results();

        self::assertSame(2, $results['submissions']);
        $questions = array_column($results['questions'], null, 'label');
        self::assertSame(['Score', 'Why', 'Day'], array_keys($questions));
        self::assertSame([7, 0], [$questions['Score']['numbers']['average'], $questions['Score']['recommendation']]);
        self::assertCount(11, $questions['Score']['bars']);
        self::assertEqualsCanonicalizing(['Great', 'Too loud'], $questions['Why']['texts']);
        self::assertSame([[
            'label' => 'Saturday',
            'count' => 2,
        ], [
            'label' => 'Sunday',
            'count' => 0,
        ]], $questions['Day']['bars']);
    }

    public function testAPeriodLeavesOutWhatIsOlder(): void
    {
        $this->em->getConnection()->executeStatement('UPDATE hive_submission SET created_at = ?', ['2020-01-01 00:00:00']);

        self::assertSame(0, $this->results('?days=7')['submissions']);
    }

    /**
     * @return array{submissions: int, questions: list<array<string, mixed>>}
     */
    private function results(string $query = ''): array
    {
        $this->client->request('GET', '/admin/api/hive/forms/' . $this->form->getUuid() . '/results' . $query);
        self::assertResponseIsSuccessful();

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function sent(int $score, string $why, string $day): Submission
    {
        $submission = new Submission($this->form);
        $submission->recordAnswers([
            self::STEP => [
                'score' => $score,
                'why' => $why,
                'day' => $day,
            ],
        ], SearchText::none(), AnswerKeys::none());
        $this->em->persist($submission);

        return $submission;
    }
}
