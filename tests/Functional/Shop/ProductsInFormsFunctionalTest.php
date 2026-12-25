<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Shop\Application\Form\ProductOptions;

/**
 * A registration that also sells a shirt, without a cart.
 */
final class ProductsInFormsFunctionalTest extends ShopFunctionalTestCase
{
    private const string URL = '/_hive/form/registration';

    private string $small;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);
        $this->em->persist(new ShopSettings());
        $this->em->flush();
    }

    public function testAVariantIsChargedTaxedAndTakenFromStock(): void
    {
        $this->form('type-' . $this->shirt->getProductType()->getId());
        $this->stock(1);

        $page = $this->client->request('GET', self::URL);
        self::assertResponseIsSuccessful();
        self::assertContains('Classic · S – €20.00', $page->filter('select[name$="[shirt]"] option')->extract(['_text']));

        $this->send($this->small);
        self::assertResponseRedirects();
        $orders = $this->em->getRepository(Order::class)->findAll();
        self::assertCount(1, $orders);
        self::assertSame([['Shirt', 'Classic · S', 2000, TaxCategory::Standard]], array_map(static fn (OrderLineInterface $line): array => [
            $line->getLabel(),
            $line->getDescription(),
            $line->getGrossMinor(),
            $line->getTaxDecision()?->category,
        ], $orders[0]->getLines()));

        $crawler = $this->client->request('GET', (string) $this->client->getResponse()->headers->get('Location'));
        $this->client->submit($crawler->selectButton('Paid')->form());
        $this->em->clear();
        self::assertSame(0, $this->em->find(Stock::class, $this->small)?->getOnHand());
    }

    public function testASoldOutVariantIsShownAndCannotBeOrdered(): void
    {
        $this->form('type-' . $this->shirt->getProductType()->getId());
        $this->stock(0);

        $page = $this->client->request('GET', self::URL);
        self::assertSame('Classic · S – €20.00 – sold out', $page->filter('option[value="' . $this->small . '"][disabled]')->text());

        $this->send($this->small);
        self::assertSame([], $this->em->getRepository(Order::class)->findAll());
    }

    public function testAListThatIsGoneOrInAnotherCurrencyOffersNothing(): void
    {
        $this->form('category-01900000-0000-7000-8000-000000000000');
        self::assertCount(0, $this->client->request('GET', self::URL)->filter('select[name$="[shirt]"]'));

        $this->form('type-' . $this->shirt->getProductType()->getId(), 'dollars', 'USD');
        self::assertCount(0, $this->client->request('GET', '/_hive/form/dollars')->filter('select[name$="[shirt]"]'));
    }

    private function send(string $variant): void
    {
        $form = $this->client->getCrawler()->filter('button[name$="[finish]"]')->form();
        $values = $form->getPhpValues();
        self::assertIsArray($values['hive_flow']);
        $values['hive_flow']['only'] = [
            ...(\is_array($values['hive_flow']['only'] ?? null) ? $values['hive_flow']['only'] : []),
            'shirt' => $variant,
        ];
        $this->client->request('POST', self::URL, $values);
    }

    private function form(string $list, string $id = 'registration', string $currency = 'EUR'): void
    {
        $form = new Form($id);
        $form->rename('Registration');
        $form->changeSubmissionSettings(new SubmissionSettings('en'));
        $mail = $form->getMailSettings();
        $form->changeMailSettings($mail->withAdminMail($mail->adminMail()->withMode(AdminMailMode::None))->withCustomerMail($mail->customerMail()->withDisabled(true))->withFromEmail('shop@example.test'));
        $step = new Step($id === 'registration' ? 'only' : $id . '-only')->retitle('Only');
        $form->formSteps()->add($step);
        $field = new Field();
        $field->rename('shirt');
        $field->relabel('Shirt');
        $field->changeType(CoreFieldType::CHOICE_WITH_PRICE);
        $field->configure([
            'optionSource' => ProductOptions::KEY . ':' . $list,
        ]);
        $step->addStepField(new StepField($step, $field));
        $this->em->persist($field);
        $this->em->persist($form);
        $this->em->persist(new FormPaymentSettings($form, new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS)->withCurrency($currency)));
        $this->em->flush();
        $this->em->clear();
    }

    private function stock(int $units): void
    {
        $variant = $this->em->find(Variant::class, $this->small);
        self::assertInstanceOf(Variant::class, $variant);
        $stock = $this->em->find(Stock::class, $this->small);
        $stock?->recount($units);
        $this->em->persist($stock ?? Stock::count($variant->getProduct(), $variant, $units));
        $this->em->flush();
        $this->em->clear();
    }
}
