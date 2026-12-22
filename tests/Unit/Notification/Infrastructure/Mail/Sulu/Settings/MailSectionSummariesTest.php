<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Mail\Sulu\Settings;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Form\Application\Mail\MailTemplateRegistry;
use Yiggle\Hive\Form\Domain\Mail\MailBranding;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Notification\Application\Mail\Composition\MailSender;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Settings\MailBrandingSection;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Settings\MailSenderSection;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleLink;
use Yiggle\Hive\Tests\Support\Form\SummarySentences;

final class MailSectionSummariesTest extends TestCase
{
    /**
     * @return iterable<string, array{?string, ?string, string, string}>
     */
    public static function senders(): iterable
    {
        yield 'standard' => [null, 'Club', 'Sent from the website’s standard address', 'Verstuurd vanaf het standaardadres van de website'];
        yield 'address only' => ['info@example.com', null, 'Sent from info@example.com', 'Verstuurd vanaf info@example.com'];
        yield 'name and address' => ['info@example.com', 'Club', 'Sent from Club (info@example.com)', 'Verstuurd vanaf Club (info@example.com)'];
    }

    #[DataProvider('senders')]
    public function testSender(?string $email, ?string $name, string $en, string $nl): void
    {
        $form = new Form('form');
        $form->changeMailSettings($form->getMailSettings()->withFromEmail($email)->withFromName($name));

        $this->assertSentences(new MailSenderSection(new MailSender('shop@example.test', 'Shop'))->summary($form), $en, $nl);
    }

    public function testAFormOnAStandardAddressThatCannotSendSaysNoMailGoesOut(): void
    {
        $this->assertSentences(
            new MailSenderSection(new MailSender('example@localhost', 'Shop'))->summary(new Form('form')),
            'No mail goes out: the website’s standard address cannot send',
            'Er gaat geen mail uit: het standaardadres van de website kan niet versturen',
        );
    }

    /**
     * @return iterable<string, array{MailBranding, string, string}>
     */
    public static function brandings(): iterable
    {
        yield 'standard' => [new MailBranding(), 'Standard look', 'Standaardopmaak'];
        yield 'footer' => [new MailBranding('Bye'), 'Own footer text', 'Eigen tekst onderaan'];
        yield 'footer and template' => [new MailBranding('Bye', 'plain'), 'Own footer text · own template', 'Eigen tekst onderaan · eigen template'];
        yield 'template' => [new MailBranding(template: 'plain'), 'Own template', 'Eigen template'];
    }

    #[DataProvider('brandings')]
    public function testBranding(MailBranding $branding, string $en, string $nl): void
    {
        $form = new Form('form');
        $form->changeMailSettings($form->getMailSettings()->withMailBranding($branding));

        $this->assertSentences(new MailBrandingSection(new MailTemplateRegistry(), new HouseStyleLink())->summary($form), $en, $nl);
    }

    private function assertSentences(?SettingsSummary $summary, string $en, string $nl): void
    {
        self::assertSame($en, SummarySentences::render($summary, 'en'));
        self::assertSame($nl, SummarySentences::render($summary, 'nl'));
    }
}
