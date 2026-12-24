<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Payment;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Notification\Application\Mail\Port\CustomerMailerInterface;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Application\PaymentMethodChoice;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class BusinessTransferFunctionalTest extends FunctionalTestCase
{
    public function testABusinessPaysByTransferAndIsInvoicedWithoutGoingToThePaymentProvider(): void
    {
        $this->hiveForm(businessTransfer: true);

        $this->post([
            'company' => 'Acme BV',
            'vat' => 'BE0123456789',
            'email' => 'buyer@example.test',
            PaymentMethodChoice::FIELD => 'offline',
        ]);

        self::assertStringNotContainsString('/_hive/fake-payment/', (string) $this->client->getResponse()->headers->get('Location'));
        $this->em->clear();
        $submission = $this->em->getRepository(Submission::class)->findOneBy([]);
        self::assertInstanceOf(Submission::class, $submission);
        self::assertSame(SubmissionStatus::Completed, $submission->getStatus());
        self::assertSame([], $this->em->getRepository(SubmissionPayment::class)->findAll());
        $order = $this->em->getRepository(Order::class)->findOneBy([]);
        self::assertInstanceOf(Order::class, $order);
        self::assertSame([OrderPaymentMethod::Offline, OrderState::Placed], [$order->getPaymentMethod(), $order->getState()]);
        $invoices = $this->em->getRepository(Invoice::class)->findAll();
        self::assertCount(1, $invoices);
        self::assertSame($order->getTotal()->minor, $invoices[0]->getAmountDueMinor());

        $mailer = self::getContainer()->get(CustomerMailerInterface::class);
        self::assertInstanceOf(CustomerMailerInterface::class, $mailer);
        self::assertTrue($mailer->sendCustomerMail($submission));
        $mail = self::getMailerMessage();
        self::assertInstanceOf(TemplatedEmail::class, $mail);
        foreach ([(string) $mail->getHtmlBody(), (string) $mail->getTextBody()] as $body) {
            self::assertStringContainsString((string) $invoices[0]->getPaymentReference(), $body);
            self::assertStringContainsString('NL91 ABNA 0417 1643 00', $body);
        }
    }

    public function testABuyerWithoutAVatNumberCannotPayByTransfer(): void
    {
        $this->hiveForm(businessTransfer: true);

        $this->post([
            'company' => 'Acme BV',
            PaymentMethodChoice::FIELD => 'offline',
        ], accepted: false);

        self::assertSelectorTextContains('body', 'Only businesses with a company name and a valid VAT number can pay by bank transfer');
        self::assertSame([], $this->em->getRepository(Order::class)->findAll());
    }

    public function testChoosingToPayOnlineGoesToThePaymentProvider(): void
    {
        $this->hiveForm(businessTransfer: true);

        $this->post([
            'company' => 'Acme BV',
            'vat' => 'BE0123456789',
            PaymentMethodChoice::FIELD => 'online',
        ]);

        $this->em->clear();
        $order = $this->em->getRepository(Order::class)->findOneBy([]);
        self::assertInstanceOf(Order::class, $order);
        self::assertSame(OrderPaymentMethod::Online, $order->getPaymentMethod());
        self::assertSame([], $this->em->getRepository(Invoice::class)->findAll());
    }

    public function testAFormWithoutTransferAsksNothing(): void
    {
        $this->hiveForm(businessTransfer: false);

        $crawler = $this->client->request('GET', '/_hive/form/supplies');

        self::assertResponseIsSuccessful();
        self::assertCount(0, $crawler->filter('input[name$="[' . PaymentMethodChoice::FIELD . ']"]'));
    }

    /**
     * @param array<string, string> $answers
     */
    private function post(array $answers, bool $accepted = true): void
    {
        $crawler = $this->client->request('GET', '/_hive/form/supplies');
        self::assertResponseIsSuccessful();
        $form = $crawler->filter('button[name$="[finish]"]')->form();
        $values = $form->getPhpValues();
        self::assertIsArray($values['hive_flow']);
        self::assertIsArray($values['hive_flow']['only']);
        $values['hive_flow']['only'] = [
            ...$values['hive_flow']['only'],
            'paper' => 'box',
            'country' => 'BE',
            ...$answers,
        ];
        $this->client->request('POST', $form->getUri(), $values);
        if ($accepted) {
            self::assertResponseRedirects();

            return;
        }
        self::assertFalse($this->client->getResponse()->isRedirect());
        $this->em->clear();
    }

    private function hiveForm(bool $businessTransfer): void
    {
        $this->client->disableReboot();
        $shop = InvoiceFixtures::completeShop();
        $shop->changeTax($shop->tax()->withEuThreshold(true));
        $this->em->persist($shop);
        $hiveForm = new Form('supplies');
        $hiveForm->rename('Supplies');
        $settings = new PaymentSettings(paymentMode: PaymentMode::Online, paymentProvider: FakePaymentProvider::ALIAS)
            ->withOwnCustomers(Buyers::Businesses, SalesRegion::Abroad)
            ->withBusinessTransferAllowed($businessTransfer);
        $this->em->persist(new FormPaymentSettings($hiveForm, $settings));
        $this->em->persist(new FormInvoiceSettings($hiveForm, InvoiceMode::OnPlacement));
        $hiveForm->changeMailSettings($hiveForm->getMailSettings()->withAdminMail($hiveForm->getMailSettings()->adminMail()->withMode(AdminMailMode::None))->withCustomerMail($hiveForm->getMailSettings()->customerMail()->withDisabled(true)->withToField('email'))->withFromEmail('shop@example.test'));
        $step = new Step('only');
        $step->retitle('Only');
        $hiveForm->formSteps()->add($step);

        $position = 0;
        foreach ([
            'paper' => [CoreFieldType::CHOICE_WITH_PRICE, [
                'taxCategory' => 'standard',
                'options' => [[
                    'value' => 'box',
                    'label' => 'Box',
                    'price' => '25.00',
                ]],
            ]],
            'country' => [CoreFieldType::COUNTRY, [
                'role' => FieldRole::BillingCountry->value,
            ]],
            'company' => [CoreFieldType::TEXT, [
                'role' => FieldRole::CompanyName->value,
            ]],
            'vat' => [CoreFieldType::TEXT, [
                'role' => FieldRole::TaxId->value,
            ]],
            'email' => [CoreFieldType::EMAIL, []],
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
