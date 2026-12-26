<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Mail\Symfony;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\RawMessage;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Mail\MailBranding;
use Yiggle\Hive\Form\Domain\Model\AdminMail;
use Yiggle\Hive\Form\Domain\Model\CustomerMail;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\MailSettings;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailFile;
use Yiggle\Hive\Notification\Application\Mail\Port\MailAttachmentProviderInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Tests\Support\Notification\BuildsSubmissionMailer;
use Yiggle\Hive\Tests\Support\Submission\FieldValueMappers;

final class SubmissionMailerCustomerMailTest extends TestCase
{
    use BuildsSubmissionMailer;

    public function testItSendsCustomerMailWhenCustomerEmailFieldIsValid(): void
    {
        $fieldValueMapper = FieldValueMappers::core();
        $translationInterface = $this->createStub(TranslatorInterface::class);
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::isInstanceOf(TemplatedEmail::class));

        $notifier = self::submissionMailer($mailer, $fieldValueMapper, $translationInterface, 'noreply@example.com', 'No Reply', new \Yiggle\Hive\Form\Application\Condition\ConditionEvaluator(), $this->createStub(\Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface::class));

        $form = $this->createConfiguredStub(FormInterface::class, [
            'getSubmissionSettings' => new SubmissionSettings(),
        ]);

        $form->method('getMailSettings')->willReturn(new MailSettings()
            ->withMailBranding(new MailBranding())
            ->withAdminMail(AdminMail::standard()
                ->withMode(AdminMailMode::None)
                ->withSubject(null))
            ->withCustomerMail(CustomerMail::standard()
                ->withDisabled(false)
                ->withToField('email')
                ->withText(null)
                ->withFormCopy(false))
            ->withFromEmail(null)
            ->withFromName(null));
        $field = new \Yiggle\Hive\Form\Domain\Model\Field('email-field');
        $field->rename('email');
        $field->changeType('email');
        $step = new \Yiggle\Hive\Form\Domain\Model\Step('contact');
        $step->addStepField(new \Yiggle\Hive\Form\Domain\Model\StepField($step, $field));
        $form->method('getSteps')->willReturn([$step]);
        $form->method('getTitle')->willReturn('Test Wizard');

        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2027-03-01 10:00'));

        $submission->method('answeredForm')->willReturnArgument(0);
        $submission->method('getData')->willReturn([
            'contact' => [
                'email' => 'customer@example.com',
            ],
        ]);

        $notifier->sendSubmissionMails($form, $submission);
    }

    public function testTheCustomerMailCarriesTheFilesOtherContextsMakeForIt(): void
    {
        $sent = [];
        $mailer = $this->createStub(MailerInterface::class);
        $mailer->method('send')->willReturnCallback(static function (RawMessage $message) use (&$sent): void {
            $sent[] = $message;
        });
        $provider = new class() implements MailAttachmentProviderInterface {
            #[\Override]
            public function attachments(FormInterface $form, SubmissionInterface $submission, ?\Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion $statusMail): array
            {
                return [new MailFile('<Invoice/>', 'invoice-1.xml', 'application/xml')];
            }
        };
        $notifier = self::submissionMailer($mailer, FieldValueMappers::core(), $this->createStub(TranslatorInterface::class), 'noreply@example.com', 'No Reply', new \Yiggle\Hive\Form\Application\Condition\ConditionEvaluator(), $this->createStub(\Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface::class), attachmentProviders: [$provider]);
        $form = $this->createConfiguredStub(FormInterface::class, [
            'getSubmissionSettings' => new SubmissionSettings(),
        ]);
        $form->method('getMailSettings')->willReturn(new MailSettings()
            ->withMailBranding(new MailBranding())
            ->withAdminMail(AdminMail::standard()->withMode(AdminMailMode::None))
            ->withCustomerMail(CustomerMail::standard()->withDisabled(false)->withToField('email')));
        $field = new \Yiggle\Hive\Form\Domain\Model\Field('email-field');
        $field->rename('email');
        $field->changeType('email');
        $step = new \Yiggle\Hive\Form\Domain\Model\Step('contact');
        $step->addStepField(new \Yiggle\Hive\Form\Domain\Model\StepField($step, $field));
        $form->method('getSteps')->willReturn([$step]);
        $form->method('getTitle')->willReturn('Test Wizard');
        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2027-03-01 10:00'));
        $submission->method('answeredForm')->willReturnArgument(0);
        $submission->method('getData')->willReturn([
            'contact' => [
                'email' => 'customer@example.com',
            ],
        ]);

        $notifier->sendSubmissionMails($form, $submission);

        self::assertCount(1, $sent);
        self::assertInstanceOf(TemplatedEmail::class, $sent[0]);
        $attachments = $sent[0]->getAttachments();
        self::assertCount(1, $attachments);
        self::assertSame('invoice-1.xml', $attachments[0]->getFilename());
    }

    public function testItResendsTheCustomerMailOnRequest(): void
    {
        $fieldValueMapper = FieldValueMappers::core();
        $translationInterface = $this->createStub(TranslatorInterface::class);
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::isInstanceOf(TemplatedEmail::class));

        $notifier = self::submissionMailer($mailer, $fieldValueMapper, $translationInterface, 'noreply@example.com', 'No Reply', new \Yiggle\Hive\Form\Application\Condition\ConditionEvaluator(), $this->createStub(\Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface::class));

        $form = $this->createConfiguredStub(FormInterface::class, [
            'getSubmissionSettings' => new SubmissionSettings(),
        ]);

        $form->method('getMailSettings')->willReturn(new MailSettings()
            ->withMailBranding(new MailBranding())
            ->withAdminMail(AdminMail::standard()
                ->withMode(AdminMailMode::None)
                ->withSubject(null))
            ->withCustomerMail(CustomerMail::standard()
                ->withDisabled(false)
                ->withToField('email')
                ->withText(null)
                ->withFormCopy(false))
            ->withFromEmail(null)
            ->withFromName(null));
        $field = new \Yiggle\Hive\Form\Domain\Model\Field('email-field');
        $field->rename('email');
        $field->changeType('email');
        $step = new \Yiggle\Hive\Form\Domain\Model\Step('contact');
        $step->addStepField(new \Yiggle\Hive\Form\Domain\Model\StepField($step, $field));
        $form->method('getSteps')->willReturn([$step]);
        $form->method('getTitle')->willReturn('Test Wizard');

        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2027-03-01 10:00'));

        $submission->method('answeredForm')->willReturnArgument(0);
        $submission->method('getData')->willReturn([
            'contact' => [
                'email' => 'customer@example.com',
            ],
        ]);

        $submission->method('getForm')->willReturn($form);

        self::assertSame('customer@example.com', $notifier->customerAddress($submission));
        self::assertTrue($notifier->sendCustomerMail($submission));
    }
}
