<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shop\Application\Fulfilment\PackedItem;
use Yiggle\Hive\Shop\Domain\Model\Promotion;
use Yiggle\Hive\Shop\UserInterface\Website\ProductPrices;
use Yiggle\Hive\Tests\Support\Shared\QueryCounter;

/**
 * 3 for 2, without a code: from the admin to the parcel.
 */
final class PromotionsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string API = '/admin/api/hive/shop/promotions';

    public function testOneOfThreeIsFreeInTheCartAndOnTheOrder(): void
    {
        $this->promote();
        $this->checkout();
        $this->open($this->small);
        self::assertSelectorTextContains('.hive-catalog-price__promotion', '3 for 2');

        $this->fillCart(2);
        self::assertSelectorNotExists('.hive-cart__gain');
        self::assertSelectorTextSame('.hive-cart__one-short', 'Add 1 more to get: 3 for 2');
        $this->client->submitForm('Update cart', [
            'units[' . $this->small . ']' => '4',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__gain', '3 for 2: 1 × free');
        self::assertSelectorNotExists('.hive-cart__one-short');
        self::assertSelectorTextContains('.hive-cart__total', '€60.00');
        self::assertSelectorTextSame('.hive-cart__line-total s', '€80.00');
        self::assertSelectorTextContains('.hive-cart__summary .hive-cart__gain', 'You save €20.00');

        $this->toCheckout();
        self::assertSelectorTextContains('.hive-receipt, .hive-order-summary', '3 for 2');
        self::assertSelectorTextSame('.hive-order-summary s', '€20.00');
        self::assertSelectorTextContains('.hive-order-summary', '3 × ');
        $this->customer();
        $this->order();
        self::assertResponseRedirects();
        $lines = [...$this->onlyOrder()->getLines()];
        self::assertSame([[3, 2000, 6000], [1, 0, 0]], array_map(static fn (OrderLineInterface $line): array => [$line->getQuantity(), $line->getUnitPriceMinor(), $line->getGrossMinor()], $lines));
        self::assertSame(6000, $this->onlyOrder()->getTotal()->minor);
        self::assertSame([4], array_map(static fn (PackedItem $item): int => $item->quantity, PackedItem::of(array_values($lines))));
        $this->pay('Paid');
        self::assertSame(OrderState::Paid, $this->onlyOrder()->getState());

        $refund = '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid() . '/refund';
        $options = $this->answer($refund);
        self::assertTrue($options['split'], 'The editor reads why one product has two lines.');
        self::assertIsArray($options['lines']);
        self::assertSame(['€60.00', '€0.00'], array_column($options['lines'], 'paid'));
        self::assertSame('You chose what was free, so there is nothing to refund. Choose the line the customer paid for.', $this->answer($refund . '/preview?quantities[1]=1')['message']);
        self::assertSame(2000, $this->answer($refund . '/preview?quantities[0]=1')['amount']);
    }

    public function testALongListAsksForPricesNoMoreOftenThanAShortOne(): void
    {
        $this->promote([
            'group' => 'some-group',
        ]);
        $products = self::getContainer()->get(ProductViewsInterface::class);
        $prices = self::getContainer()->get(ProductPrices::class);
        self::assertInstanceOf(ProductViewsInterface::class, $products);
        self::assertInstanceOf(ProductPrices::class, $prices);
        $shown = array_values($products->ofProducts([$this->shirt->getId()], 'en'));
        self::assertSame(self::queriesFor($prices, $shown), self::queriesFor($prices, [...$shown, ...$shown, ...$shown]));
    }

    public function testTheSecondAtHalfPriceForSomeProducts(): void
    {
        $this->promote([
            'name' => 'Second half price',
            'every' => 2,
            'percent' => 50,
            'scope' => 'products',
            'products' => [$this->shirt->getId()],
        ]);
        $this->fillCart(2);
        self::assertSelectorTextContains('.hive-cart__gain', 'Second half price: 1 × €10.00');
        self::assertSelectorTextContains('.hive-cart__total', '€30.00');
    }

    public function testItCountsWhileItLastsAndCachedPagesHearOfIt(): void
    {
        $id = $this->promote([
            'startsAt' => '2020-01-01T00:00:00',
            'endsAt' => '2020-02-01T00:00:00',
        ]);
        $this->fillCart(3);
        self::assertSelectorNotExists('.hive-cart__gain');
        $this->client->request('GET', self::API . '?locale=en');
        self::assertStringContainsString('"text":"Ended"', (string) $this->client->getResponse()->getContent());

        $promotion = $this->em->find(Promotion::class, $id);
        self::assertInstanceOf(Promotion::class, $promotion);
        $promotion->shown(new \DateTimeImmutable('2020-01-15'));
        $this->em->flush();
        self::assertStringContainsString('1 sale', $this->turn());
        self::assertStringContainsString('0 sale', $this->turn());
    }

    public function testTheAdminSaysWhatIsMissingAndKeepsANamePerLanguage(): void
    {
        foreach ([[
            'name' => '',
        ], [
            'every' => 1,
        ], [
            'percent' => 101,
        ], [
            'percent' => 'half',
        ], [
            'startsAt' => 'soon',
        ], [
            'startsAt' => '2027-02-01T00:00:00',
            'endsAt' => '2027-01-01T00:00:00',
        ], [
            'scope' => 'collections',
        ]] as $wrong) {
            $this->client->jsonRequest('POST', self::API . '?locale=en', $wrong + self::defaults());
            self::assertResponseStatusCodeSame(422, json_encode($wrong, \JSON_THROW_ON_ERROR));
        }
        $id = $this->promote();
        $this->client->jsonRequest('PUT', self::API . '/' . $id . '?locale=nl', [
            'name' => '3 halen, 2 betalen',
            'startsAt' => '2027-02-01T09:00:00',
        ]);
        self::assertResponseIsSuccessful();
        $this->client->jsonRequest('PUT', self::API . '/' . $id . '?locale=nl', [
            'startsAt' => '',
        ]);
        $this->client->request('GET', self::API . '/' . $id . '?locale=en');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertSame(['3 for 2', 3, 100, null, 'everything'], [$data['name'], $data['every'], $data['percent'], $data['startsAt'], $data['scope']]);
        $this->client->request('GET', self::API . '?locale=nl');
        self::assertStringContainsString('"label":"3 halen, 2 betalen","sub":"one of every 3 free \u00b7 Everybody \u00b7 Everything you sell"', (string) $this->client->getResponse()->getContent());
        $this->client->request('DELETE', self::API . '/' . $id);
        self::assertResponseStatusCodeSame(204);
    }

    /**
     * @param array<string, mixed> $more
     */
    private function promote(array $more = []): string
    {
        $this->client->jsonRequest('POST', self::API . '?locale=en', $more + self::defaults());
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
            'name' => '3 for 2',
            'every' => 3,
            'percent' => 100,
            'group' => 'everybody',
            'scope' => 'everything',
            'active' => true,
        ];
    }

    /**
     * @param list<ProductView> $products
     */
    private static function queriesFor(ProductPrices $prices, array $products): int
    {
        QueryCounter::reset();
        $prices->cards($products);

        return QueryCounter::count();
    }

    /**
     * @return array<array-key, mixed>
     */
    private function answer(string $url): array
    {
        $this->client->request('GET', $url);
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);

        return $answer;
    }

    private function turn(): string
    {
        self::assertNotNull(self::$kernel);
        $command = new CommandTester(new Application(self::$kernel)->find('yiggle:hive:turn-sales'));
        $command->execute([]);

        return $command->getDisplay();
    }
}
