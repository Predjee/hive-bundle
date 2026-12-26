<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Application\Mail\Admin;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Notification\Application\Mail\Admin\SentMailDetailContributor;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailSender;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\SentMailQueryInterface;
use Yiggle\Hive\Submission\Application\Admin\TimelineEvent;
use Yiggle\Hive\Submission\Domain\Model\Submission;

final class SentMailDetailContributorTest extends TestCase
{
    public function testMailsTheFormHadNobodyToSendToAreNotShownAsSent(): void
    {
        self::assertSame(['mail.payment_failed'], $this->keys(new Form('form'), null));
    }

    public function testMailsThatCouldGoOutAreShownAsSent(): void
    {
        $form = new Form('form');
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withReceivers([[
            'type' => 'receiver',
            'email' => 'office@example.test',
        ]])));

        self::assertSame(['mail.admin_notification', 'mail.confirmation', 'mail.payment_failed'], $this->keys($form, 'person@example.test'));
    }

    public function testATurnedOffConfirmationIsNotShownAsSent(): void
    {
        $form = new Form('form');
        $form->changeMailSettings($form->getMailSettings()->withCustomerMail($form->getMailSettings()->customerMail()->withDisabled(true)));

        self::assertSame(['mail.payment_failed'], $this->keys($form, 'person@example.test'));
    }

    public function testAMailWithoutASenderShowsAsNotSent(): void
    {
        $form = new Form('form');
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withReceivers([[
            'type' => 'receiver',
            'email' => 'office@example.test',
        ]])));

        self::assertSame(['mail_unsent.admin_notification', 'mail_unsent.confirmation', 'mail_unsent.other'], $this->keys($form, 'person@example.test', 'example@localhost'));
    }

    /**
     * @return list<string>
     */
    private function keys(Form $form, ?string $customerAddress, string $defaultSender = 'shop@example.test'): array
    {
        $submission = new Submission($form, 'submission');
        $at = new \DateTimeImmutable('2026-12-08 12:00');

        $sentMails = $this->createStub(SentMailQueryInterface::class);
        $sentMails->method('sentFor')->willReturn([
            'admin_notification' => $at,
            'confirmation' => $at,
            'payment_failed' => $at,
        ]);
        $customers = $this->createStub(CustomerMailerInterface::class);
        $customers->method('customerAddress')->willReturn($customerAddress);

        return array_map(static fn (TimelineEvent $event): string => str_replace('yiggle_hive.submission.timeline.', '', $event->label), new SentMailDetailContributor($sentMails, $customers, new MailSender($defaultSender, 'Shop'))->events($submission));
    }
}
