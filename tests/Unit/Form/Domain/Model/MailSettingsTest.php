<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Mail\MailBranding;
use Yiggle\Hive\Form\Domain\Mail\StatusMail;
use Yiggle\Hive\Form\Domain\Model\AdminMail;
use Yiggle\Hive\Form\Domain\Model\CustomerMail;
use Yiggle\Hive\Form\Domain\Model\MailSettings;
use Yiggle\Hive\Payment\Domain\Mail\StatusMailType;

final class MailSettingsTest extends TestCase
{
    public function testDefaultsSendBothMailsWithAFormCopyForTheAdminOnly(): void
    {
        $settings = new MailSettings();
        $admin = $settings->adminMail();
        $customer = $settings->customerMail();

        self::assertSame(AdminMailMode::PerSubmission, $admin->mode());
        self::assertFalse($customer->isDisabled());
        self::assertTrue($admin->includesFormCopy());
        self::assertFalse($customer->includesFormCopy());
        self::assertFalse($admin->includesReceipt());
        self::assertFalse($customer->includesReceipt());
        self::assertSame([], $admin->receivers());
        self::assertSame([], $customer->textBlocks());
        self::assertNull($admin->subject());
        self::assertNull($settings->getFromEmail());
        self::assertEquals(new MailBranding(), $settings->getMailBranding());
        self::assertFalse($settings->getStatusMail(StatusMailType::PaymentReminder)->enabled);
    }

    public function testWithersReturnANewInstanceAndLeaveTheOriginalUntouched(): void
    {
        $original = new MailSettings();
        $receivers = [[
            'type' => 'to',
            'email' => 'office@example.test',
        ]];
        $blocks = [[
            'text' => '<p>Bring water</p>',
        ]];

        $changed = $original
            ->withFromName('Office')
            ->withAdminMail(AdminMail::standard()
                ->withSubject('New registration')
                ->withText('<p>Admin</p>')
                ->withReceivers($receivers)
                ->withMode(AdminMailMode::None)
                ->withFormCopy(false)
                ->withReceipt(true))
            ->withCustomerMail(CustomerMail::standard()
                ->withSubject('Thanks')
                ->withText('<p>Customer</p>')
                ->withToField('email')
                ->withTextBlocks($blocks)
                ->withDisabled(true)
                ->withFormCopy(true)
                ->withReceipt(true));

        self::assertNotSame($original, $changed);
        self::assertEquals(new MailSettings(), $original);
        self::assertSame('Office', $changed->getFromName());
        $admin = $changed->adminMail();
        self::assertSame('New registration', $admin->subject());
        self::assertSame('<p>Admin</p>', $admin->text());
        self::assertSame($receivers, $admin->receivers());
        self::assertSame(AdminMailMode::None, $admin->mode());
        self::assertFalse($admin->includesFormCopy());
        self::assertTrue($admin->includesReceipt());
        $customer = $changed->customerMail();
        self::assertSame('Thanks', $customer->subject());
        self::assertSame('<p>Customer</p>', $customer->text());
        self::assertSame('email', $customer->toField());
        self::assertSame($blocks, $customer->textBlocks());
        self::assertTrue($customer->isDisabled());
        self::assertTrue($customer->includesFormCopy());
        self::assertTrue($customer->includesReceipt());
    }

    public function testAPartsWithersLeaveThePartUntouched(): void
    {
        $admin = AdminMail::standard();
        $customer = CustomerMail::standard();

        $admin->withMode(AdminMailMode::DailyDigest)->withSubject('x');
        $customer->withDisabled(true)->withToField('email');

        self::assertEquals(AdminMail::standard(), $admin);
        self::assertEquals(CustomerMail::standard(), $customer);
    }

    public function testFromEmailIsTrimmedAndLowerCased(): void
    {
        self::assertSame('office@example.test', new MailSettings()->withFromEmail('  Office@Example.TEST ')->getFromEmail());
        self::assertNull(new MailSettings()->withFromEmail('x@example.test')->withFromEmail(null)->getFromEmail());
    }

    public function testStatusMailsAreStoredPerTypeWithoutTouchingTheOthers(): void
    {
        $reminder = new StatusMail(true, 'Reminder', '<p>Pay</p>', 48);
        $failed = new StatusMail(true, 'Failed');

        $settings = new MailSettings()
            ->withStatusMail(StatusMailType::PaymentReminder, $reminder)
            ->withStatusMail(StatusMailType::PaymentFailed, $failed);

        self::assertEquals($reminder, $settings->getStatusMail(StatusMailType::PaymentReminder));
        self::assertEquals($failed, $settings->getStatusMail(StatusMailType::PaymentFailed));
    }

    public function testBrandingRoundTripsAndAnEmptyBrandingResetsToDefaults(): void
    {
        $branding = new MailBranding('#ff6600', 7, 'Footer');

        $settings = new MailSettings()->withMailBranding($branding);
        self::assertEquals($branding, $settings->getMailBranding());

        self::assertEquals(new MailBranding(), $settings->withMailBranding(new MailBranding())->getMailBranding());
    }

    public function testEmptyTextBlocksAreStoredAsNone(): void
    {
        $customer = CustomerMail::standard()
            ->withTextBlocks([[
                'text' => 'x',
            ]])
            ->withTextBlocks([]);

        self::assertSame([], $customer->textBlocks());
        self::assertEquals(CustomerMail::standard(), $customer);
    }
}
