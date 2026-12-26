<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Mail\Symfony;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\RawMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Condition\ConditionEvaluator;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Port\MailDocumentsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Tests\Support\Notification\BuildsSubmissionMailer;
use Yiggle\Hive\Tests\Support\Submission\FieldValueMappers;

final class SubmissionMailerConditionalMailTest extends TestCase
{
    use BuildsSubmissionMailer;

    /**
     * @param list<string> $expectedReceivers
     */
    #[DataProvider('answers')]
    public function testReceiversAndTextBlocksFollowTheAnswers(string $distance, array $expectedReceivers, string $expectedText): void
    {
        [$admin, $customer] = $this->send($distance);

        self::assertSame($expectedReceivers, array_map(static fn (Address $address): string => $address->getAddress(), $admin->getTo()));
        self::assertSame($expectedText, $customer->getContext()['introText']);
        self::assertSame('<p>Welcome</p>', $admin->getContext()['introText']);
    }

    public function testTheFilesOfATextGoAlongOnlyWhenItsConditionHolds(): void
    {
        self::assertSame(['map-7.pdf'], self::attached($this->send('5')[1]));
        self::assertSame([], self::attached($this->send('15')[1]));
        self::assertSame([], self::attached($this->send('5')[0]), 'Not with the mail to the organisation.');
    }

    /**
     * @return list<string|null>
     */
    private static function attached(TemplatedEmail $mail): array
    {
        return array_values(array_map(static fn (DataPart $part): ?string => $part->getFilename(), $mail->getAttachments()));
    }

    /**
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function answers(): iterable
    {
        yield 'long route' => ['10', ['office@example.test', 'route@example.test'], "<p>Welcome</p>\n<p>Long route for Ann</p>"];
        yield 'short route' => ['5', ['office@example.test'], "<p>Welcome</p>\n<p>Short route</p>"];
        yield 'no match' => ['15', ['office@example.test'], '<p>Welcome</p>'];
    }

    public function testUnreadableRuleNeverMatches(): void
    {
        [$admin] = $this->send('10', [
            'match' => 'all',
            'rules' => [[
                'operator' => 'is',
            ]],
        ]);

        self::assertSame(['office@example.test'], array_map(static fn (Address $address): string => $address->getAddress(), $admin->getTo()));
    }

    /**
     * @param array<string, mixed>|null $routeRule
     * @return array{TemplatedEmail, TemplatedEmail}
     */
    private function send(string $distance, ?array $routeRule = null): array
    {
        $sent = [];
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(static function (RawMessage $message) use (&$sent): void {
            $sent[] = $message;
        });

        $form = new Form('form');
        $form->rename('Walk');
        $form->changeMailSettings($form->getMailSettings()->withCustomerMail($form->getMailSettings()->customerMail()->withToField('email')));
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withText('<p>Welcome</p>')));
        $form->changeMailSettings($form->getMailSettings()->withCustomerMail($form->getMailSettings()->customerMail()->withText('<p>Welcome</p>')));
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withReceivers([
            [
                'type' => 'receiver',
                'email' => 'office@example.test',
            ],
            [
                'type' => 'receiver',
                'email' => 'route@example.test',
                'conditions' => $routeRule ?? self::distanceIs('10'),
            ],
        ])));
        $form->changeMailSettings($form->getMailSettings()->withCustomerMail($form->getMailSettings()->customerMail()->withTextBlocks([
            [
                'text' => '<p>Long route for {{name}}</p>',
                'conditions' => self::distanceIs('10'),
            ],
            [
                'text' => '<p>Short route</p>',
                'files' => [7],
                'conditions' => self::distanceIs('5'),
            ],
        ])));

        $step = new Step('route');
        $form->formSteps()->add($step);
        foreach ([
            'name' => 'text',
            'email' => 'email',
            'distance' => 'text',
        ] as $name => $type) {
            $field = new Field($name . '-field');
            $field->rename($name);
            $field->changeType($type);
            $step->addStepField(new StepField($step, $field));
        }

        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2027-03-01 10:00'));

        $submission->method('answeredForm')->willReturnArgument(0);
        $submission->method('getData')->willReturn([
            'route' => [
                'name' => 'Ann',
                'email' => 'ann@example.test',
                'distance' => $distance,
            ],
        ]);
        $submission->method('getCurrency')->willReturn('EUR');

        $calculator = $this->createStub(PriceCalculatorInterface::class);
        $calculator->method('getReceipt')->willReturn(new Receipt([], 0));

        $documents = $this->createStub(MailDocumentsInterface::class);
        $documents->method('files')->willReturnCallback(static fn (array $ids): array => array_map(static fn (int $id): MailFile => new MailFile('%PDF', \sprintf('map-%d.pdf', $id), 'application/pdf'), $ids));

        self::submissionMailer($mailer, FieldValueMappers::core(), $this->createStub(TranslatorInterface::class), 'noreply@example.test', 'Forms', new ConditionEvaluator(), $calculator, documents: $documents)
            ->sendSubmissionMails($form, $submission);

        self::assertCount(2, $sent);
        self::assertInstanceOf(TemplatedEmail::class, $sent[0]);
        self::assertInstanceOf(TemplatedEmail::class, $sent[1]);

        return [$sent[0], $sent[1]];
    }

    /**
     * @return array<string, mixed>
     */
    private static function distanceIs(string $value): array
    {
        return [
            'match' => 'all',
            'rules' => [[
                'field' => [
                    'step' => 'route',
                    'name' => 'distance',
                ],
                'operator' => 'is',
                'value' => $value,
            ]],
        ];
    }
}
