<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Mail\Symfony;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Mail\MailBranding;
use Yiggle\Hive\Form\Domain\Model\AdminMail;
use Yiggle\Hive\Form\Domain\Model\CustomerMail;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Model\MailSettings;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Tests\Support\Notification\BuildsSubmissionMailer;
use Yiggle\Hive\Tests\Support\Submission\FieldValueMappers;

final class SubmissionMailerInvalidReceiversTest extends TestCase
{
    use BuildsSubmissionMailer;

    public function testItDoesNotSendAdminMailWhenAllReceiverEmailsAreInvalid(): void
    {
        $fieldValueMapper = FieldValueMappers::core();
        $translationInterface = $this->createStub(TranslatorInterface::class);
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::never())->method('send');

        $notifier = self::submissionMailer($mailer, $fieldValueMapper, $translationInterface, 'noreply@example.com', 'No Reply', new \Yiggle\Hive\Form\Application\Condition\ConditionEvaluator(), $this->createStub(\Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface::class));

        $form = $this->createConfiguredStub(FormInterface::class, [
            'getSubmissionSettings' => new SubmissionSettings(),
        ]);

        $form->method('getMailSettings')->willReturn(new MailSettings()
            ->withMailBranding(new MailBranding())
            ->withAdminMail(AdminMail::standard()
                ->withMode(AdminMailMode::PerSubmission)
                ->withReceivers([
                    [
                        'type' => 'receiver',
                        'email' => 'not-an-email',
                        'name' => 'Bad',
                        'receiverType' => 'to',
                    ],
                    [
                        'type' => 'receiver',
                        'email' => '',
                        'name' => 'Empty',
                        'receiverType' => 'cc',
                    ],
                ])
                ->withSubject(null)
                ->withText(null))
            ->withCustomerMail(CustomerMail::standard()
                ->withDisabled(true)
                ->withFormCopy(false))
            ->withFromEmail(null)
            ->withFromName(null));
        $form->method('getSteps')->willReturn([]);
        $form->method('getTitle')->willReturn('Test Wizard');

        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getCreatedAt')->willReturn(new \DateTimeImmutable('2027-03-01 10:00'));

        $submission->method('answeredForm')->willReturnArgument(0);
        $submission->method('getData')->willReturn([]);

        $notifier->sendSubmissionMails($form, $submission);
    }
}
