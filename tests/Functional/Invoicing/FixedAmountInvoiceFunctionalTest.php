<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Symfony\Component\Translation\LocaleSwitcher;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRenderer;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Infrastructure\Twig\HtmlInvoiceRenderer;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class FixedAmountInvoiceFunctionalTest extends FunctionalTestCase
{
    public function testAFixedAmountAtTheStandardRateIsInvoicedWithItsVat(): void
    {
        $invoice = $this->invoiceFor(TaxCategory::Standard);

        self::assertSame([1033, 217, 1250], [$invoice->getNetMinor(), $invoice->getTaxMinor(), $invoice->getTotalMinor()]);
        $html = $this->html($invoice);
        self::assertStringContainsString('10,33', $html);
        self::assertStringContainsString('2,17', $html);
        self::assertStringContainsString('21', $html);
        self::assertStringNotContainsString('vrijgesteld', $html);
    }

    public function testAnExemptFixedAmountSaysWhyNoVatIsCharged(): void
    {
        $invoice = $this->invoiceFor(TaxCategory::Exempt);

        self::assertSame([1250, 0, 1250], [$invoice->getNetMinor(), $invoice->getTaxMinor(), $invoice->getTotalMinor()]);
        $html = $this->html($invoice);
        self::assertStringContainsString('vrijgesteld (over € 12,50)', $html);
        self::assertSame(1, substr_count($html, 'Deze levering is vrijgesteld van belasting.'));
    }

    public function testTheInvoiceSpeaksItsOwnLanguageWhateverTheRequestSpeaks(): void
    {
        $invoice = $this->invoiceFor(TaxCategory::Standard);
        $locales = self::getContainer()->get(LocaleSwitcher::class);
        self::assertInstanceOf(LocaleSwitcher::class, $locales);
        $locales->setLocale('en');

        $dutch = $this->html($invoice);
        foreach (['Omschrijving', 'Totaal', 'Te betalen'] as $label) {
            self::assertStringContainsString($label, $dutch);
        }
        self::assertStringNotContainsString('Amount due', $dutch);
        self::assertSame('en', $locales->getLocale(), 'Rendering gives the locale back.');

        $locales->setLocale('nl');
        $english = $this->html($invoice, 'en');
        foreach (['Description', 'Total', 'Amount due'] as $label) {
            self::assertStringContainsString($label, $english);
        }
        self::assertSame('nl', $locales->getLocale());
    }

    private function invoiceFor(TaxCategory $category): Invoice
    {
        $this->hiveForm($category);
        $crawler = $this->client->request('GET', '/_hive/form/membership');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('button[name$="[finish]"]')->form();
        $values = $form->getPhpValues();
        self::assertIsArray($values['hive_flow']);
        self::assertIsArray($values['hive_flow']['only']);
        $values['hive_flow']['only'] = [
            ...$values['hive_flow']['only'],
            'name' => 'Ada',
            'country' => 'NL',
        ];
        $this->client->request('POST', $form->getUri(), $values);
        self::assertResponseRedirects();

        $this->em->clear();
        $invoices = $this->em->getRepository(Invoice::class)->findAll();
        self::assertCount(1, $invoices);

        return $invoices[0];
    }

    private function html(Invoice $invoice, string $locale = 'nl'): string
    {
        $htmlRenderer = self::getContainer()->get(HtmlInvoiceRenderer::class);
        self::assertInstanceOf(HtmlInvoiceRenderer::class, $htmlRenderer);

        return str_replace("\u{a0}", ' ', html_entity_decode(strip_tags(new InvoiceRenderer($htmlRenderer)->render($invoice, $locale)->content)));
    }

    private function hiveForm(TaxCategory $category): void
    {
        $this->client->disableReboot();
        $this->em->persist(InvoiceFixtures::completeShop());
        $hiveForm = new Form('membership');
        $hiveForm->rename('Membership');
        $settings = new PaymentSettings(paymentMode: PaymentMode::Offline)
            ->withFixedAmount('12.50')
            ->withFixedAmountTax($category, false);
        $this->em->persist(new FormPaymentSettings($hiveForm, $settings));
        $this->em->persist(new FormInvoiceSettings($hiveForm, InvoiceMode::OnPlacement));
        $hiveForm->changeMailSettings($hiveForm->getMailSettings()->withAdminMail($hiveForm->getMailSettings()->adminMail()->withMode(AdminMailMode::None))->withCustomerMail($hiveForm->getMailSettings()->customerMail()->withDisabled(true)));
        $step = new Step('only');
        $step->retitle('Only');
        $hiveForm->formSteps()->add($step);
        $position = 0;
        foreach ([
            'name' => [CoreFieldType::TEXT, []],
            'country' => [CoreFieldType::COUNTRY, [
                'role' => FieldRole::BillingCountry->value,
            ]],
        ] as $name => [$type, $config]) {
            $field = new Field($name . '-field');
            $field->rename($name);
            $field->relabel(ucfirst($name));
            $field->changeType($type);
            $field->configure($config);
            $link = new StepField($step, $field);
            $link->placeAt($position++);
            $step->addStepField($link);
            $this->em->persist($field);
        }
        $this->em->persist($hiveForm);
        $this->em->flush();
    }
}
