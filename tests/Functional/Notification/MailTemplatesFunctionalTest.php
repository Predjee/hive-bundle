<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Notification;

use PHPUnit\Framework\Attributes\DataProvider;
use Twig\Environment;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Notification\Application\Mail\Branding\BrandMailTheme;
use Yiggle\Hive\Notification\Application\Mail\Branding\ResolvedMailBranding;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Notification\MailSnapshotContext;

/**
 * The bundle's mails as a host without overrides gets them, and the blocks a host template overrides. Run with
 * UPDATE_SNAPSHOTS=1 after a deliberate change of the markup.
 */
final class MailTemplatesFunctionalTest extends FunctionalTestCase
{
    private const string FIXTURES = __DIR__ . '/../../Fixtures/Mail';

    private const array BLOCKS = ['hive_mail_head', 'hive_mail_header', 'hive_mail_intro', 'hive_mail_actions', 'hive_mail_answers', 'hive_mail_receipt', 'hive_mail_footer'];

    /**
     * @return iterable<string, array{string}>
     */
    public static function mails(): iterable
    {
        yield 'form mail' => ['form_mail'];
        yield 'daily summary' => ['admin_digest'];
    }

    #[DataProvider('mails')]
    public function testAMailRendersAsItsSnapshot(string $mail): void
    {
        $html = $this->render('@YiggleHive/notification/mail/' . $mail . '.html.twig', $mail);

        $file = self::FIXTURES . '/' . $mail . '.html';
        if (getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents($file, $html);
        }
        self::assertSame((string) file_get_contents($file), $html);
    }

    #[DataProvider('mails')]
    public function testEveryBlockOfTheContractExists(string $mail): void
    {
        $twig = $this->twig();
        $template = $twig->load('@YiggleHive/notification/mail/' . $mail . '.html.twig');

        foreach (self::BLOCKS as $block) {
            self::assertTrue($template->hasBlock($block), $block);
        }
    }

    public function testAHostTemplateReplacesOneBlockAndKeepsTheRest(): void
    {
        $twig = $this->twig();
        $template = $twig->createTemplate(
            "{% extends '@YiggleHive/notification/mail/form_mail.html.twig' %}"
            . '{% block hive_mail_footer %}Sent by the walking club{% endblock %}',
        );

        $html = $template->render(MailSnapshotContext::formMail(self::form(), self::branding()));

        self::assertStringContainsString('Sent by the walking club', $html);
        self::assertStringNotContainsString('Club<br />', $html);
        self::assertStringContainsString('Hello Ann &amp; Bob', $html);
    }

    private function render(string $template, string $mail): string
    {
        // Amounts follow the process locale, which another test may have switched.
        $locale = \Locale::getDefault();
        \Locale::setDefault('en');
        try {
            return $this->renderIn($template, $mail);
        } finally {
            \Locale::setDefault($locale);
        }
    }

    private function renderIn(string $template, string $mail): string
    {
        $context = $mail === 'form_mail'
            ? MailSnapshotContext::formMail(self::form(), self::branding())
            : MailSnapshotContext::digest(self::form(), self::branding());

        return $this->twig()->render($template, $context);
    }

    private function twig(): Environment
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        return $twig;
    }

    private static function form(): Form
    {
        $form = new Form('branded');
        $form->rename('Registration');

        return $form;
    }

    private static function branding(): ResolvedMailBranding
    {
        return new ResolvedMailBranding(BrandMailTheme::of(BrandDefaults::brand()), 'https://example.test/logo.png', "Club\nUtrecht", '', '');
    }
}
