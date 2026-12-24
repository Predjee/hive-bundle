<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Notification;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormBrand;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Notification\Application\Mail\Branding\BrandMailTheme;
use Yiggle\Hive\Notification\Application\Mail\Branding\ResolvedMailBranding;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Kernel\Notification\TestAdminMailRecipient;

final class MailBrandingFunctionalTest extends FunctionalTestCase
{
    public function testHtmlMailUsesTheBranding(): void
    {
        $html = $this->render('html', self::branding('#ff6600', 'https://example.test/logo.png', "Walking club\nUtrecht"));

        self::assertStringContainsString('background-color:#ff6600', $html);
        self::assertStringContainsString('<img src="https://example.test/logo.png"', $html);
        self::assertStringContainsString("Walking club<br />\nUtrecht", $html);
        self::assertStringNotContainsString('#a3c644', $html);
        self::assertStringNotContainsString('Yiggle', $html);
    }

    public function testWithoutFooterTextTheSenderIsShown(): void
    {
        $html = $this->render('html', self::branding('#0f172a', null, null));

        self::assertStringContainsString('&copy; ' . date('Y') . ' Walking club', $html);
        self::assertStringNotContainsString('<img', $html);
    }

    public function testPlainTextVersion(): void
    {
        $text = $this->render('txt', self::branding('#0f172a', null, 'Footer & more'));

        self::assertStringContainsString("Registration\n\nHello Ann & Bob", $text);
        self::assertStringContainsString('Name: Ann', $text);
        self::assertStringContainsString('Reference: ref-1', $text);
        self::assertStringContainsString('Footer & more', $text);
        self::assertStringNotContainsString('<', $text);
    }

    public function testTestMailSendsBothMailsToTheEditor(): void
    {
        $this->client->disableReboot();
        $form = new Form('test-mail-form');
        $form->rename('Walk');
        $form->changeMailSettings($form->getMailSettings()->withFromEmail('office@example.test'));
        $form->changeMailSettings($form->getMailSettings()->withAdminMail($form->getMailSettings()->adminMail()->withSubject('Registration of {{name}}')));
        $step = new Step('contact');
        $form->formSteps()->add($step);
        $field = new Field('name-field');
        $field->rename('name');
        $field->relabel('Name');
        $field->changeType('text');
        $step->addStepField(new StepField($step, $field));
        $this->em->persist($field);
        $this->em->persist($form);
        $this->em->persist($brand = new FormBrand($form));
        $brand->rebrand(BrandColor::fromHex('#ff6600'), null);
        $this->em->flush();

        $this->client->request('POST', '/admin/api/hive/forms/test-mail-form/test-mail', server: [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseIsSuccessful();
        self::assertEmailCount(2);
        $mail = self::getMailerMessage();
        self::assertInstanceOf(TemplatedEmail::class, $mail);
        self::assertSame('editor@example.test', $mail->getTo()[0]->getAddress());
        self::assertSame('[Test] Registration of Example Name', $mail->getSubject());
        self::assertStringContainsString('#ff6600', (string) $mail->getHtmlBody());
        self::assertNotEmpty($mail->getTextBody());
    }

    public function testTestMailNeedsAnAddress(): void
    {
        $this->client->disableReboot();
        $form = new Form('test-mail-form');
        $form->rename('Walk');
        $this->em->persist($form);
        $this->em->flush();
        $recipient = self::getContainer()->get(TestAdminMailRecipient::class);
        self::assertInstanceOf(TestAdminMailRecipient::class, $recipient);
        $recipient->email = null;

        $this->client->request('POST', '/admin/api/hive/forms/test-mail-form/test-mail', server: [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertEmailCount(0);
    }

    private static function branding(string $primary, ?string $logoUrl, ?string $footerText): ResolvedMailBranding
    {
        $brand = BrandDefaults::brand()->withOverrides(new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex($primary),
        ]));

        return new ResolvedMailBranding(BrandMailTheme::of($brand), $logoUrl, $footerText, '', '');
    }

    private function render(string $format, ResolvedMailBranding $branding): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $hiveForm = new Form('branded');
        $hiveForm->rename('Registration');

        return $twig->render('@YiggleHive/notification/mail/form_mail.' . $format . '.twig', [
            'hiveForm' => $hiveForm,
            'branding' => $branding,
            'senderName' => 'Walking club',
            'fields' => [[
                'label' => 'Name',
                'value' => 'Ann',
                'width' => 12,
            ]],
            'introText' => '<p>Hello Ann &amp; Bob</p>',
            'introPlain' => 'Hello Ann & Bob',
            'showData' => true,
            'receipt' => null,
            'currency' => 'EUR',
            'reference' => 'ref-1',
            'paymentStatus' => 'completed',
        ]);
    }
}
