<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application\Admin;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\IdentityTranslator;
use Yiggle\Hive\Form\Application\Condition\ConditionEvaluator;
use Yiggle\Hive\Form\Domain\Definition\FormDefinition;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SectionAction;
use Yiggle\Hive\Submission\Application\Admin\SectionActionTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAnswerDisplay;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailBuilder;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionTimeline;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\FormDefinitionRecord;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Submission\FieldValueMappers;

final class SubmissionDetailBuilderTest extends TestCase
{
    public function testWithoutContributorsThePaneHasAnswersAndHistoryOnly(): void
    {
        self::assertSame(['answers', 'history'], $this->types([]));
    }

    public function testASubmissionWithItsOwnQuestionsGetsNoNotice(): void
    {
        self::assertSame(['answers', 'history'], array_column($this->build([], reconstructed: false), 'type'));
    }

    public function testAReconstructedSubmissionSaysItShowsTheCurrentQuestions(): void
    {
        $sections = $this->build([], reconstructed: true);

        self::assertSame(['notice', 'answers', 'history'], array_column($sections, 'type'));
        self::assertSame([
            'type' => 'notice',
            'tone' => 'info',
            'text' => 'yiggle_hive.submission.inbox.detail.current_questions',
        ], array_intersect_key($sections[0], array_flip(['type', 'tone', 'text'])));
    }

    public function testContributedSectionsAreOrderedByTypeAndKeepTheirOrderWithinAType(): void
    {
        $first = $this->contributor([
            SubmissionDetailSection::money([
                'status' => null,
                'lines' => [],
                'discounts' => [],
                'subtotal' => null,
                'vat' => [],
                'total' => '€0.00',
                'note' => null,
                'method' => null,
            ]),
            SubmissionDetailSection::notice(NoticeTone::Pending, 'first'),
        ]);
        $second = $this->contributor([
            SubmissionDetailSection::documents([]),
            SubmissionDetailSection::notice(NoticeTone::Problem, 'second'),
        ]);

        $sections = $this->build([$first, $second]);

        self::assertSame(['notice', 'notice', 'answers', 'money', 'documents', 'history'], array_column($sections, 'type'));
        self::assertSame(['first', 'second'], array_column(array_slice($sections, 0, 2), 'text'));
    }

    public function testAnswersSectionIsLeftOutWhenNoStepHasAnswers(): void
    {
        $submission = new Submission(new Form('empty'), 'empty');

        $detail = $this->builder([])->build($submission, 'en');

        self::assertSame(['history'], array_column($detail['sections'], 'type'));
    }

    public function testAnActionGetsItsAdminEndpoint(): void
    {
        $contributor = $this->contributor([
            SubmissionDetailSection::documents([])->withActions(new SectionAction('mail_again', 'Mail again', 'hive_test_mail_again', [
                'uuid' => 'submission',
            ], SectionActionTone::Danger)),
        ]);

        $documents = $this->build([$contributor])[1];

        self::assertSame([[
            'key' => 'mail_again',
            'label' => 'Mail again',
            'tone' => 'danger',
            'endpoint' => '/admin/api/hive/hive_test_mail_again/submission',
            'dialog' => null,
        ]], $documents['actions']);
    }

    public function testARouteOutsideTheAdminIsRejected(): void
    {
        $contributor = $this->contributor([
            SubmissionDetailSection::documents([])->withActions(new SectionAction('leave', 'Leave', 'website_page')),
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('outside the admin');

        $this->build([$contributor]);
    }

    public function testARepeatableGroupShowsEveryEntryAsLabelsAndValuesWithoutEmptyFields(): void
    {
        $form = new Form('form');
        $step = new Step('participants-step');
        $step->retitle('Participants');
        $form->formSteps()->add($step);
        $group = new Field('group');
        $group->rename('participants');
        $group->relabel('Participants');
        $group->changeType('repeatable_group');
        $group->configure([
            'rowFields' => [
                [
                    'name' => 'firstname',
                    'type' => 'text',
                    'label' => 'First name',
                ],
                [
                    'name' => 'distance',
                    'type' => 'choice',
                    'label' => 'Distance',
                    'options' => [[
                        'label' => '5 kilometres',
                        'value' => '5',
                    ]],
                ],
                [
                    'name' => 'phone',
                    'type' => 'tel',
                    'label' => 'Phone',
                ],
            ],
        ]);
        $step->addStepField(new StepField($step, $group));
        $submission = new Submission($form, 'submission');
        $submission->recordAnswers([
            'participants-step' => [
                'participants' => [
                    [
                        'firstname' => 'Jan',
                        'distance' => '5',
                        'phone' => null,
                    ],
                    [
                        'firstname' => 'Piet',
                        'distance' => '5',
                        'phone' => '0612345678',
                    ],
                ],
            ],
        ], SearchText::none(), AnswerKeys::none());

        $fieldTypes = $this->createStub(FieldTypeRegistryInterface::class);
        $fieldTypes->method('takesAnswers')->willReturn(true);
        $builder = new SubmissionDetailBuilder(new SubmissionAnswerDisplay(FieldValueMappers::core(), new ConditionEvaluator(), $fieldTypes, new IdentityTranslator()), new SubmissionTimeline(new IdentityTranslator()), new IdentityTranslator(), $this->createStub(UrlGeneratorInterface::class));

        self::assertSame([
            'label' => 'Participants',
            'value' => '2',
            'rows' => [
                [[
                    'label' => 'First name',
                    'value' => 'Jan',
                ], [
                    'label' => 'Distance',
                    'value' => '5 kilometres',
                ]],
                [[
                    'label' => 'First name',
                    'value' => 'Piet',
                ], [
                    'label' => 'Distance',
                    'value' => '5 kilometres',
                ], [
                    'label' => 'Phone',
                    'value' => '0612345678',
                ]],
            ],
        ], $builder->build($submission, 'en')['sections'][0]['steps'][0]['answers'][0]);
    }

    public function testAnEarlierSubmissionKeepsTheQuestionItAnswered(): void
    {
        $form = new Form('form');
        $step = new Step('step');
        $step->retitle('You');
        $form->formSteps()->add($step);
        $field = new Field();
        $field->rename('name')->relabel('First name')->changeType('text');
        $step->addStepField(new StepField($step, $field));
        $submission = new Submission($form, 'submission');
        $submission->answeredAgainst(new FormDefinitionRecord(FormDefinition::of($form), new \DateTimeImmutable()));
        $submission->recordAnswers([
            'step' => [
                'name' => 'Ann',
            ],
        ], SearchText::none(), AnswerKeys::none());
        $field->relabel('Given name');

        $fieldTypes = $this->createStub(FieldTypeRegistryInterface::class);
        $fieldTypes->method('takesAnswers')->willReturn(true);
        $builder = new SubmissionDetailBuilder(new SubmissionAnswerDisplay(FieldValueMappers::core(), new ConditionEvaluator(), $fieldTypes, new IdentityTranslator()), new SubmissionTimeline(new IdentityTranslator()), new IdentityTranslator(), $this->createStub(UrlGeneratorInterface::class));

        self::assertSame('First name', $builder->build($submission, 'en')['sections'][0]['steps'][0]['answers'][0]['label']);
    }

    /**
     * @param list<SubmissionSectionsInterface> $contributors
     *
     * @return list<string>
     */
    private function types(array $contributors): array
    {
        return array_column($this->build($contributors), 'type');
    }

    /**
     * @param list<SubmissionSectionsInterface> $contributors
     *
     * @return list<array<string, mixed>>
     */
    private function build(array $contributors, ?bool $reconstructed = null): array
    {
        $form = new Form('form');
        $step = new Step('contact');
        $step->retitle('Contact');
        $form->formSteps()->add($step);
        $field = new Field('email-field');
        $field->rename('email');
        $field->relabel('E-mail');
        $field->changeType('email');
        $step->addStepField(new StepField($step, $field));

        $submission = new Submission($form, 'submission');
        if ($reconstructed !== null) {
            $submission->answeredAgainst(new FormDefinitionRecord(FormDefinition::of($form), new \DateTimeImmutable(), $reconstructed));
        }
        $submission->recordAnswers([
            'contact' => [
                'email' => 'person@example.test',
            ],
        ], SearchText::none(), AnswerKeys::none());

        /** @var list<array<string, mixed>> $sections */
        $sections = $this->builder($contributors)->build($submission, 'en')['sections'];

        return $sections;
    }

    /**
     * @param list<SubmissionSectionsInterface> $contributors
     */
    private function builder(array $contributors): SubmissionDetailBuilder
    {
        $fieldTypes = $this->createStub(FieldTypeRegistryInterface::class);
        $fieldTypes->method('takesAnswers')->willReturn(true);

        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters): string => str_starts_with($route, 'hive_')
                ? '/admin/api/hive/' . $route . '/' . implode('/', $parameters)
                : '/page',
        );

        return new SubmissionDetailBuilder(new SubmissionAnswerDisplay(FieldValueMappers::core(), new ConditionEvaluator(), $fieldTypes, new IdentityTranslator()), new SubmissionTimeline(new IdentityTranslator()), new IdentityTranslator(), $urls, $contributors);
    }

    /**
     * @param list<SubmissionDetailSection> $sections
     */
    private function contributor(array $sections): SubmissionSectionsInterface
    {
        $contributor = $this->createStub(SubmissionSectionsInterface::class);
        $contributor->method('sections')->willReturn($sections);

        return $contributor;
    }
}
