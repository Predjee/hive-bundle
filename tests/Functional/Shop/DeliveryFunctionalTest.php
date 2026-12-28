<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * How goods get to the customer: made in the admin, chosen in the checkout, on the order.
 */
final class DeliveryFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string API = '/admin/api/hive/shop/delivery-methods';

    public function testTheChosenMethodIsALineWithTheCostToTheCountry(): void
    {
        $this->sellAbroad();
        $home = $this->method('Home delivery', [['NL', '4.95', '50'], ['BE', '7.50', null]]);
        $this->method('Express', [['NL', '12', null]]);
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer([
            'billing_country' => 'BE',
        ]);
        self::assertSame(['Home delivery – €7.50'], $this->offered());

        $this->order($home);
        self::assertResponseRedirects();
        self::assertSame([['Classic · S', 2000], ['Delivery', 750]], $this->lines());
    }

    public function testDeliveryIsFreeFromTheAmountAndTakesTheTaxOfTheGoods(): void
    {
        $home = $this->method('Home delivery', [['', '4.95', '40']]);
        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        self::assertSame(['Home delivery – free'], $this->offered());
        $this->order($home);
        self::assertSame([['Classic · S', 4000]], $this->lines());
    }

    public function testNothingIsAskedWhenNothingIsSent(): void
    {
        $this->method('Home delivery', [['', '4.95', null]]);
        $terms = new Terms($this->shirt->getId(), $this->shirt->getId());
        $terms->supply(SupplyKind::Service);
        $this->em->persist($terms);
        $this->em->flush();
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        self::assertSame([], $this->offered());
        $this->order();
        self::assertResponseRedirects();
    }

    public function testACountryWithoutAPriceOrdersNothing(): void
    {
        $this->sellAbroad();
        $this->method('Home delivery', [['NL', '4.95', null]]);
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer([
            'billing_country' => 'BE',
        ]);
        $this->order();
        self::assertStringContainsString('We cannot deliver this order to your country.', (string) $this->client->getResponse()->getContent());
        self::assertSame([], $this->em->getRepository(Order::class)->findAll());
    }

    public function testCollectedGoodsAreSuppliedInTheShop(): void
    {
        $this->sellAbroad();
        $id = $this->method('Pick up', [], 'pick_up');
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer([
            'billing_country' => 'BE',
            'company_name' => 'Frites BV',
            'tax_id' => 'BE0428759497',
        ]);
        self::assertSame(['Pick up – free'], $this->offered());
        $this->order($id);
        self::assertSame([['Classic · S', 2000]], $this->lines());
    }

    public function testTheAdminRefusesACountryTwiceAndAMethodWithoutAPrice(): void
    {
        $this->client->jsonRequest('POST', self::API . '?locale=en', [
            'name' => 'Home delivery',
            'rates' => [],
        ]);
        self::assertResponseStatusCodeSame(422);
        $this->client->jsonRequest('POST', self::API . '?locale=en', [
            'name' => 'Home delivery',
            'rates' => [[
                'countries' => ['NL'],
                'price' => '1',
            ], [
                'countries' => ['BE', 'NL'],
                'price' => '2',
            ]],
        ]);
        self::assertResponseStatusCodeSame(422);
        $this->client->jsonRequest('POST', self::API . '?locale=en', [
            'name' => 'Home delivery',
            'rates' => [[
                'countries' => ['NL'],
                'price' => '',
            ]],
        ]);
        self::assertResponseStatusCodeSame(422, 'Sending is never free by accident.');
        self::assertStringContainsString('Fill in 0 when sending costs nothing', (string) $this->client->getResponse()->getContent());

        $id = $this->method('Home delivery', [['NL', '4.95', '50']]);
        $this->client->jsonRequest('PUT', self::API . '/' . $id . '?locale=nl', [
            'name' => 'Thuisbezorgd',
            'active' => false,
            'beforePayment' => true,
        ]);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', self::API . '/' . $id . '?locale=en');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertSame(['Home delivery', false, true, 'as_goods', '4.95', '50.00'], [$data['name'], $data['active'], $data['beforePayment'], $data['taxCategory'], $data['rates'][0]['price'], $data['rates'][0]['freeFrom']]);
        $this->client->request('GET', self::API . '?locale=en');
        self::assertStringContainsString('"label":"Home delivery","sub":"Send \u00b7 Netherlands \u20ac4.95, free from \u20ac50.00","badges":[{"tone":"neutral","text":"Off"}]', (string) $this->client->getResponse()->getContent());
        $this->client->request('DELETE', self::API . '/' . $id);
        self::assertResponseStatusCodeSame(204);
    }

    /**
     * @param list<array{string, string, string|null}> $rates country, price and free from
     */
    private function method(string $name, array $rates, string $way = 'send'): string
    {
        $this->client->jsonRequest('POST', self::API . '?locale=en', [
            'name' => $name,
            'way' => $way,
            'active' => true,
            'rates' => array_map(static fn (array $rate): array => [
                'countries' => $rate[0] === '' ? [] : [$rate[0]],
                'price' => $rate[1],
                'freeFrom' => $rate[2],
            ], $rates),
        ]);
        self::assertResponseStatusCodeSame(201);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertIsString($data['id']);

        return $data['id'];
    }

    private function sellAbroad(): void
    {
        $settings = $this->em->getRepository(ShopSettings::class)->findAll()[0];
        $settings->changeTax($settings->tax()->withCustomers(Buyers::ConsumersAndBusinesses, SalesRegion::Abroad));
        $this->em->flush();
    }

    /**
     * @return list<array{string, int}>
     */
    private function lines(): array
    {
        return array_map(static fn (OrderLineInterface $line): array => [$line->getLabel(), $line->getGrossMinor()], $this->onlyOrder()->getLines());
    }
}
