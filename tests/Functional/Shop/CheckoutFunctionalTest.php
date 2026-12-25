<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Form\Application\Admin\Structure\FormKindStarter;
use Yiggle\Hive\Form\Domain\Mail\AdminMailMode;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * From the cart to an order, with the checkout as a new one starts.
 */
final class CheckoutFunctionalTest extends ShopFunctionalTestCase
{
    private string $small;

    private string $payUrl = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);
        $this->em->persist(new ShopSettings());
        $this->em->flush();
    }

    public function testACartIsOrderedPaidAndEmptied(): void
    {
        $this->checkout();
        $this->stock(3);
        $this->fillCart(2);
        $this->toCheckout();
        self::assertRouteSame('hive_shop_checkout');
        self::assertSelectorExists('.hive-col-6 input[name$="[first_name]"]');
        self::assertSelectorTextContains('label[for$="_delivery_street"]', '*');
        self::assertSelectorNotExists('input[name$="[delivery_street]"][required]');

        $this->customer();
        self::assertSelectorTextContains('#hive-receipt-container', '€40.00');
        $this->order();
        self::assertResponseRedirects();

        $order = $this->onlyOrder();
        self::assertSame([['Classic · S', 2, 4000, 'shop:' . $this->small]], array_map(static fn (OrderLineInterface $line): array => [$line->getLabel(), $line->getQuantity(), $line->getGrossMinor(), $line->getItemReference()], $order->getLines()));
        self::assertSame('Amsterdam', $order->getBilling()->city);
        self::assertNull($order->getDeliveryAddress());
        self::assertSame(3, $this->em->find(Stock::class, $this->small)?->getOnHand());
        self::assertCount(1, $this->cartOf()->getLines());

        $this->pay('Paid');
        $this->em->clear();
        self::assertSame(1, $this->em->find(Stock::class, $this->small)?->getOnHand());
        self::assertSame([], $this->cartOf()->getLines());
        $this->client->request('GET', '/_hive/en/checkout');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a[href^="/_hive/form/"]');
    }

    public function testAFailedPaymentKeepsTheCartAndItsLastUnit(): void
    {
        $this->checkout();
        $this->stock(1);
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();

        // The visitor goes back without paying: the unit their own order holds is still theirs.
        $this->client->request('GET', '/_hive/en/cart');
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');
        self::assertSelectorNotExists('.is-unavailable');

        $this->pay('Cancelled');
        $this->client->request('GET', '/_hive/en/checkout');
        self::assertSelectorTextContains('button[name="hive_again"]', 'Change my order');
        self::assertCount(1, $this->cartOf()->getLines());
    }

    public function testTheVisitorsOwnUnpaidOrderNeverMakesTheLastUnitSoldOut(): void
    {
        $this->checkout();
        $this->stock(1);
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();

        $this->client->request('GET', '/_hive/en/checkout');
        $this->customer();
        $this->order();

        self::assertResponseRedirects();
        self::assertSame(2, $this->em->getRepository(Order::class)->count([]));
    }

    public function testAnOrderPaidLaterKeepsItsUnitsAndEmptiesTheCart(): void
    {
        $this->checkout(new PaymentSettings(PaymentMode::Offline));
        $this->stock(3);
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer([
            'deliver_elsewhere' => '1',
            'delivery_name' => 'An',
            'delivery_street' => 'Kerkstraat 1',
            'delivery_postal_code' => '2000',
            'delivery_city' => 'Antwerpen',
        ]);
        $this->order();

        self::assertSame('Antwerpen', $this->onlyOrder()->getDeliveryAddress()?->city);
        self::assertSame(1, $this->em->find(Stock::class, $this->small)?->getOnHand());
        self::assertSame([], $this->cartOf()->getLines());
    }

    public function testABelgianBusinessWithAVatNumberIsReverseCharged(): void
    {
        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $settings->changeTax($settings->tax()->withCustomers(Buyers::ConsumersAndBusinesses, SalesRegion::Abroad));
        $this->em->flush();
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer([
            'company_name' => 'Peeters NV',
            'tax_id' => 'BE0123456789',
            'billing_country' => 'BE',
        ]);
        $this->order();

        $order = $this->onlyOrder();
        self::assertSame(TaxScheme::ReverseCharge, $order->getLines()[0]->getTaxDecision()?->scheme);
        self::assertSame(1653, $order->getTotal()->minor);
        self::assertSame('Peeters NV', $order->getCustomer()->companyName);
    }

    public function testNothingIsOrderedThatDiffersFromWhatTheVisitorSaw(): void
    {
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->price($this->shirt->getId(), 2500, 'now');

        $this->order();

        self::assertResponseStatusCodeSame(409);
        self::assertStringContainsString('Something in your cart changed.', (string) $this->client->getResponse()->getContent());
        self::assertSame(0, $this->em->getRepository(Submission::class)->count([]));
        $this->client->request('GET', '/_hive/en/checkout');
        self::assertResponseRedirects('/_hive/en/cart');
    }

    public function testACheckoutInAnotherCurrencyOrdersNothing(): void
    {
        $this->checkout(new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS, 'USD'));
        $this->fillCart(1);
        $this->toCheckout();
        $this->expectLoggedErrors(...array_fill(0, 4, '/^(Order line source "shop_cart" returned a line|Yiggle Hive: the checkout)/'));
        $this->customer();

        $this->order();

        self::assertResponseStatusCodeSame(409);
        self::assertSame(0, $this->em->getRepository(Order::class)->count([]));
    }

    public function testMoreThanIsLeftOrAnEmptyCartGoesBackToTheCart(): void
    {
        $this->checkout();
        $this->client->request('GET', '/_hive/en/checkout');
        self::assertResponseRedirects('/_hive/en/cart');

        $this->stock(3);
        $this->fillCart(3);
        $this->stock(2);
        $this->toCheckout();

        self::assertRouteSame('hive_shop_cart');
        self::assertSelectorTextContains('.hive-cart__note', 'Only 2 left.');
        self::assertSelectorTextContains('.hive-cart__total', '€40.00');
    }

    public function testWithoutACheckoutOnlineTheCartOffersNone(): void
    {
        $this->fillCart(1);

        self::assertSelectorNotExists('.hive-cart__checkout');
    }

    private function checkout(?PaymentSettings $payment = null): void
    {
        $kind = self::getContainer()->get('test.checkout_form_kind');
        self::assertInstanceOf(CheckoutFormKind::class, $kind);
        $starter = self::getContainer()->get('test.form_kind_starter');
        self::assertInstanceOf(FormKindStarter::class, $starter);
        $form = new Form('checkout', CheckoutFormKind::KEY);
        $form->rename('Checkout');
        $form->changeSubmissionSettings(new SubmissionSettings('en'));
        foreach ($kind->requiredSteps() as $position => $required) {
            $form->formSteps()->add(new Step($required->key, kindStep: $required->key)->retitle($required->title)->placeAt($position));
        }
        $starter->fill($form, $kind);
        $mail = $form->getMailSettings();
        self::assertSame('email', $mail->customerMail()->toField());
        $form->changeMailSettings($mail->withAdminMail($mail->adminMail()->withMode(AdminMailMode::None))->withCustomerMail($mail->customerMail()->withDisabled(true))->withFromEmail('shop@example.test'));
        $this->em->persist($form);
        $this->em->persist(new FormPaymentSettings($form, $payment ?? new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS)));
        $this->em->flush();
        $this->em->clear();
    }

    private function stock(int $units): void
    {
        $stock = $this->em->find(Stock::class, $this->small);
        $stock?->recount($units);
        $variant = $this->em->find(Variant::class, $this->small);
        self::assertInstanceOf(Variant::class, $variant);
        $this->em->persist($stock ?? Stock::count($variant->getProduct(), $variant, $units));
        $this->em->flush();
    }

    private function fillCart(int $units): void
    {
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->shirt->getId(),
            'item' => $this->small,
            'units' => (string) $units,
        ]);
        $this->client->followRedirect();
    }

    private function toCheckout(): void
    {
        $this->client->submitForm('Checkout');
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, string> $more
     */
    private function customer(array $more = []): void
    {
        $this->step('customer', '[next]', [
            'first_name' => 'Jan',
            'last_name' => 'Bakker',
            'email' => 'jan@example.test',
            'billing_street' => 'Damrak 1',
            'billing_postal_code' => '1012 AB',
            'billing_city' => 'Amsterdam',
        ] + $more);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('button[name$="[finish]"]', 'Order and pay');
    }

    private function order(): void
    {
        $this->step('order', '[finish]', [
            'terms' => '1',
        ]);
        $this->payUrl = (string) $this->client->getResponse()->headers->get('Location');
    }

    /**
     * @param array<string, string> $answers
     */
    private function step(string $step, string $button, array $answers): void
    {
        $form = $this->client->getCrawler()->filter('button[name$="' . $button . '"]')->form();
        $values = $form->getPhpValues();
        self::assertIsArray($values['hive_flow']);
        $values['hive_flow'][$step] = [...(\is_array($values['hive_flow'][$step] ?? null) ? $values['hive_flow'][$step] : []), ...$answers];
        $this->client->request('POST', '/_hive/form/checkout', $values);
    }

    private function pay(string $outcome): void
    {
        $crawler = $this->client->request('GET', $this->payUrl);
        self::assertResponseIsSuccessful();
        $this->client->submit($crawler->selectButton($outcome)->form());
        self::assertResponseStatusCodeSame(303);
        $this->client->followRedirect();
    }

    private function onlyOrder(): Order
    {
        $this->em->clear();
        $orders = $this->em->getRepository(Order::class)->findAll();
        self::assertCount(1, $orders);

        return $orders[0];
    }

    private function cartOf(): Cart
    {
        $this->em->clear();
        $cart = $this->em->getRepository(Cart::class)->findOneBy([]);
        self::assertInstanceOf(Cart::class, $cart);

        return $cart;
    }
}
