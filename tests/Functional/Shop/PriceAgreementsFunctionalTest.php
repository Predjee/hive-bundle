<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;

/**
 * Less per unit for who orders more, from the admin to the order.
 */
final class PriceAgreementsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string API = '/admin/api/hive/shop/price-agreements';

    public function testMoreAtOnceCostsLessOnThePageInTheCartAndOnTheOrder(): void
    {
        $this->agree([
            'steps' => [[
                'from' => 3,
                'value' => '10%',
            ], [
                'from' => 10,
                'value' => '15,00',
            ]],
        ]);
        $this->checkout();
        $this->open($this->small);
        self::assertSelectorCount(2, '.hive-catalog-price__step');
        self::assertSelectorTextContains('.hive-catalog-price__step', 'From 3 units: €18.00 each');
        self::assertSelectorTextContains('.hive-catalog-price__amount', '€20.00');
        self::assertSelectorNotExists('[data-controller="yiggle--hive-bundle--own-price"]');

        $this->fillCart(2);
        self::assertSelectorTextContains('.hive-cart__total', '€40.00');
        $this->client->submitForm('Update cart', [
            'units[' . $this->small . ']' => '3',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__total', '€54.00');
        self::assertStringNotContainsString('The price changed', (string) $this->client->getResponse()->getContent());

        $this->toCheckout();
        $this->customer();
        $this->order();
        self::assertResponseRedirects();
        self::assertSame([[3, 1800]], array_map(static fn (OrderLineInterface $line): array => [$line->getQuantity(), $line->getUnitPriceMinor()], [...$this->onlyOrder()->getLines()]));
    }

    public function testAnAgreementIsAboutSomeProductsOrACategoryOfThem(): void
    {
        $type = 'type-' . $this->shirt->getProductType()->getId();
        foreach ([[
            'products' => [$this->shirt->getId()],
            'scope' => 'products',
        ], [
            'collections' => [$type],
            'scope' => 'collections',
        ]] as $about) {
            $id = $this->agree($about);
            $this->open($this->small);
            self::assertSelectorCount(1, '.hive-catalog-price__step', $about['scope']);
            $this->client->request('DELETE', self::API . '/' . $id);
            self::assertResponseStatusCodeSame(204);
        }
        $this->agree([
            'products' => ['another'],
            'scope' => 'products',
        ]);
        $this->open($this->small);
        self::assertSelectorNotExists('.hive-catalog-price__step');
    }

    public function testTheAdminSaysWhatIsMissing(): void
    {
        foreach ([[
            'name' => ' ',
        ], [
            'steps' => [],
        ], [
            'steps' => [[
                'from' => 1,
                'value' => '10%',
            ]],
        ], [
            'steps' => [[
                'from' => 5,
                'value' => '',
            ]],
        ], [
            'steps' => [[
                'from' => 5,
                'value' => 'cheap',
            ]],
        ], [
            'steps' => [[
                'from' => 5,
                'value' => '10%',
            ], [
                'from' => '5',
                'value' => '20%',
            ]],
        ], [
            'scope' => 'products',
        ]] as $wrong) {
            $this->client->jsonRequest('POST', self::API, $wrong + self::defaults());
            self::assertResponseStatusCodeSame(422, json_encode($wrong, \JSON_THROW_ON_ERROR));
        }

        $id = $this->agree();
        $this->client->jsonRequest('PUT', self::API . '/' . $id, [
            'active' => false,
        ]);
        self::assertResponseIsSuccessful();
        $this->client->request('GET', self::API . '/' . $id);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertSame(['everybody', 'everything', '10%', false], [$data['group'], $data['scope'], $data['steps'][0]['value'], $data['active']]);
        $this->client->request('GET', self::API);
        self::assertStringContainsString('"sub":"Everybody \u00b7 Everything you sell \u00b7 from 3: 10% off","badges":[{"tone":"neutral","text":"Off"}]', (string) $this->client->getResponse()->getContent());
        $this->open($this->small);
        self::assertSelectorNotExists('.hive-catalog-price__step');
    }

    /**
     * @param array<string, mixed> $more
     */
    private function agree(array $more = []): string
    {
        $this->client->jsonRequest('POST', self::API, $more + self::defaults());
        self::assertResponseStatusCodeSame(201);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertIsString($data['id']);

        return $data['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private static function defaults(): array
    {
        return [
            'name' => 'More at once',
            'group' => 'everybody',
            'scope' => 'everything',
            'steps' => [[
                'from' => 3,
                'value' => '10%',
            ]],
            'active' => true,
        ];
    }
}
