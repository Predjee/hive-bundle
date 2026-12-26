<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Form\Application\Admin\Overview\OverviewWarning;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Shared\Domain\Tax\TaxScheme;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Overview\CheckoutWarnings;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * From the cart to an order, with the checkout as a new one starts.
 */
final class CheckoutFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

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
        $this->expectLoggedErrors(...array_fill(0, 5, '/^(Order line source "shop_cart" returned a line|Yiggle Hive: the checkout)/'));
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

    public function testTheOverviewSaysThatNobodyCanReadTheTerms(): void
    {
        $this->checkout();
        $warnings = function (): array {
            $this->em->clear();
            $form = $this->em->find(Form::class, 'checkout');
            self::assertInstanceOf(Form::class, $form);

            return array_map(static fn (OverviewWarning $warning): string => $warning->key, new CheckoutWarnings()->warnings($form));
        };
        self::assertSame(['yiggle_hive.form.overview.warnings.checkout.no_terms_link'], $warnings());

        $terms = $this->em->getRepository(Field::class)->findOneBy([
            'name' => 'terms',
        ]);
        self::assertInstanceOf(Field::class, $terms);
        $terms->configure([
            ...$terms->getConfig(),
            'linkUrl' => '/terms',
        ]);
        $this->em->flush();
        self::assertSame([], $warnings());
    }

    public function testWithoutACheckoutOnlineTheCartOffersNone(): void
    {
        $this->fillCart(1);

        self::assertSelectorNotExists('.hive-cart__checkout');
    }
}
