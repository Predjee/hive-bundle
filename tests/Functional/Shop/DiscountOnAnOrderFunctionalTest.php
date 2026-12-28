<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountConditions;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;

/**
 * Shirts of 20 euro, sent for 5 euro.
 */
final class DiscountOnAnOrderFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testACodeCanLeaveDeliveryOut(): void
    {
        $delivery = $this->shop(new DiscountConditions(coversSurcharges: false));
        $this->orderWith($delivery, 1);

        self::assertSame(2300, $this->onlyOrder()->getTotal()->minor);
    }

    public function testDeliveryIsCoveredUnlessTheCodeSaysOtherwise(): void
    {
        $delivery = $this->shop(new DiscountConditions());
        $this->orderWith($delivery, 1);

        self::assertSame(2250, $this->onlyOrder()->getTotal()->minor);
    }

    public function testACancelledOrderGivesTheCodeBack(): void
    {
        $this->orderWith($this->shop(new DiscountConditions()), 1);
        $this->pay('Paid');
        $uses = function (): int {
            $this->em->clear();

            return $this->em->getRepository(DiscountCode::class)->findOneBy([])?->usage()->uses() ?? -1;
        };
        self::assertSame(1, $uses());

        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid() . '/cancel');
        self::assertResponseIsSuccessful();
        self::assertSame(0, $uses());
    }

    public function testACodeFromAnAmountSaysHowMuchMoreAndDeliveryDoesNotHelp(): void
    {
        $delivery = $this->shop(new DiscountConditions(2500));
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $crawler = $this->client->getCrawler();
        $form = $crawler->filter('button[name$="[finish]"]')->form()->getPhpValues();
        self::assertIsArray($form['hive_flow']);
        $form['hive_flow']['order'] = [
            'delivery' => $delivery,
            'fw:discount_code' => 'TEN',
        ];
        $this->client->request('POST', '/_hive/receipt-preview/checkout', $form);
        self::assertStringContainsString('TEN gives a discount from €25.00. Order for €5.00 more to use it.', (string) $this->client->getResponse()->getContent());

        $this->client->back();
        $this->orderNow($delivery);
        self::assertSelectorTextContains('body', 'The code TEN gives a discount from €25.00.');
        self::assertSame([], $this->em->getRepository(Order::class)->findAll());
    }

    public function testAWrongCodeSaysSoWhileOneTypes(): void
    {
        $delivery = $this->shop(new DiscountConditions());
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $form = $this->client->getCrawler()->filter('button[name$="[finish]"]')->form()->getPhpValues();
        self::assertIsArray($form['hive_flow']);
        $form['hive_flow']['order'] = [
            'delivery' => $delivery,
            'fw:discount_code' => 'NOPE',
        ];
        $this->client->request('POST', '/_hive/receipt-preview/checkout', $form);
        self::assertStringContainsString('“NOPE” gives no discount on this order.', (string) $this->client->getResponse()->getContent());

        $form['hive_flow']['order']['fw:discount_code'] = 'TEN';
        $this->client->request('POST', '/_hive/receipt-preview/checkout', $form);
        self::assertStringNotContainsString('gives no discount', (string) $this->client->getResponse()->getContent());
    }

    public function testTheSameCodeWorksOnceTheAmountIsReached(): void
    {
        $delivery = $this->shop(new DiscountConditions(2500));
        $this->orderWith($delivery, 2);

        self::assertSame(4050, $this->onlyOrder()->getTotal()->minor);
    }

    private function shop(DiscountConditions $conditions): string
    {
        $this->checkout(new PaymentSettings(PaymentMode::Online, FakePaymentProvider::ALIAS)->withDiscountCodesEnabled(true));
        $this->em->persist(new DiscountCode()->changeCode('TEN')->changeValue(10)->changeConditions($conditions));
        $method = new DeliveryMethod(Labels::of([
            'en' => 'By post',
        ]), DeliveryWay::Send, 'EUR');
        $method->charge([new DeliveryRate([], 500)], 'EUR');
        $this->em->persist($method);
        $this->em->flush();

        return $method->getId();
    }

    private function orderWith(string $delivery, int $units): void
    {
        $this->fillCart($units);
        $this->toCheckout();
        $this->customer();
        $this->orderNow($delivery);
        self::assertResponseRedirects();
    }

    private function orderNow(string $delivery): void
    {
        $this->step('order', '[finish]', [
            'terms' => '1',
            'delivery' => $delivery,
            'fw:discount_code' => 'TEN',
        ]);
        $this->payUrl = (string) $this->client->getResponse()->headers->get('Location');
    }
}
