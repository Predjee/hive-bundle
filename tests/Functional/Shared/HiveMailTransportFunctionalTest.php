<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shared;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionMailerInterface;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsAlertInterface;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;
use Yiggle\Hive\Submission\Application\Sample\SampleSubmissionFactory;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\HiveTransportTestKernel;

final class HiveMailTransportFunctionalTest extends FunctionalTestCase
{
    private const string HIVE = 'memory://hive';

    private const string MAIN = 'memory://main';

    public function testFormMailsGoThroughTheHiveTransportAndAreCounted(): void
    {
        $form = new Form('transport-form');
        $form->rename('Registration');
        $form->changeMailSettings($form->getMailSettings()->withFromEmail('office@example.test'));
        $this->em->persist($form);
        $this->em->flush();
        $sample = $this->service(SampleSubmissionFactory::class)->create($form, 'ann@example.test', null);

        $sent = $this->service(SubmissionMailerInterface::class)->sendTestMails($sample, 'office@example.test');

        self::assertGreaterThan(0, $sent);
        self::assertCount($sent, self::getMailerMessages(self::HIVE));
        self::assertCount(0, self::getMailerMessages(self::MAIN));
        self::assertSame($sent, $this->service(MailVolumeInterface::class)->lastDay());
    }

    public function testShopMailsGoThroughTheHiveTransport(): void
    {
        $this->service(ShopSettingsAlertInterface::class)->sensitiveSettingsChanged([OrderingActivity::TAX_RATE], ['office@example.test']);

        self::assertCount(1, self::getMailerMessages(self::HIVE));
        self::assertCount(0, self::getMailerMessages(self::MAIN));
    }

    public function testTheSitesOwnMailsKeepTheDefaultTransport(): void
    {
        $this->service(MailerInterface::class)->send(new Email()->from('site@example.test')->to('a@example.test')->subject('Site')->text('Site mail'));

        self::assertCount(1, self::getMailerMessages(self::MAIN));
        self::assertCount(0, self::getMailerMessages(self::HIVE));
        self::assertSame(0, $this->service(MailVolumeInterface::class)->lastDay());
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return HiveTransportTestKernel::class;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
