<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Warehouse;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Event\StockChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Picking\Application\Shelf\ShelfPlacesInterface;
use Yiggle\Hive\Picking\Domain\Event\BoxSentEvent;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Tests\Functional\Shop\OrdersThroughTheCheckout;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\WarehouseTestKernel;
use Yiggle\Hive\Warehouse\Application\Goods\Shelves;
use Yiggle\Hive\Warehouse\Domain\Model\Place;

final class WarehouseFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string URL = '/admin/api/hive/warehouse';

    #[\Override]
    protected static function getKernelClass(): string
    {
        return WarehouseTestKernel::class;
    }

    public function testNewGoodsGetAPlaceAndCanBeSold(): void
    {
        $this->stock(10);
        $this->places('A1-01', 'A1-12');
        self::assertSame(['A1-01', 'A1-02', 'A1-03'], \array_slice(array_column($this->ask('GET')['places'], 'code'), 0, 3));
        $before = $this->forSale();

        $this->putIn('a1-10', 4);
        $this->putIn('A1-02', 2, false);
        self::assertSame($before + 4, $this->forSale(), 'What only had no place yet was in the stock already.');

        $found = $this->ask('GET', '?search=TS-0')['products'];
        self::assertSame([[['A1-02', 2], ['A1-10', 4]], 6, $before + 4, 0, $before - 2], [array_map(static fn (array $place): array => [$place['code'], $place['units']], $found[0]['places']), $found[0]['onShelves'], $found[0]['forSale'], $found[0]['toSend'], $found[0]['withoutPlace']]);
        self::assertSame([], $this->ask('GET', '?search=TS-0')['places'], 'Its places are on the product.');
        self::assertSame([['TS-0', 4]], array_map(static fn (array $goods): array => [$goods['number'], $goods['units']], $this->ask('GET', '?search=A1-10')['places'][0]['goods']));
        self::assertSame([], $this->ask('GET', '?search=A1-10')['products'], 'A code that is on a shelf means that shelf.');
    }

    public function testTheNumberOfAProductWithVariantsFindsWhatLiesOnAShelf(): void
    {
        $variants = array_map(static fn (Variant $variant): string => $variant->getId(), $this->shirt->getVariants());
        self::assertSame($variants, array_column($this->ask('GET', '?search=' . $this->shirt->getSku())['products'], 'item'));
    }

    public function testMovingAndCounting(): void
    {
        $this->stock(10);
        $this->places('A1', 'A2');
        $this->putIn('A1', 5);
        $stock = $this->forSale();

        $this->ask('POST', '/goods/move', [
            'from' => 'A1',
            'to' => 'A2',
            'item' => $this->small,
            'units' => 3,
        ]);
        self::assertSame($stock, $this->forSale());
        self::assertStringContainsString('2', $this->ask('POST', '/goods/move', [
            'from' => 'A1',
            'to' => 'A2',
            'item' => $this->small,
            'units' => 3,
        ], 422)['message']);

        $this->ask('POST', '/goods/count', [
            'place' => 'A2',
            'item' => $this->small,
            'units' => 1,
        ]);
        self::assertSame($stock - 2, $this->forSale(), 'Two are gone, so two fewer can be sold.');
        $moves = $this->ask('GET', '/products/' . $this->small)['moves'];
        self::assertEqualsCanonicalizing([['counted', -2, null, 'A2'], ['moved', 3, 'A1', 'A2'], ['received', 5, null, 'A1']], array_map(static fn (array $move): array => [$move['kind'], $move['units'], $move['from'], $move['to']], $moves));
    }

    public function testShelfStockAndLogChangeTogetherOrNotAtAll(): void
    {
        $this->stock(10);
        $this->places('A1', '');
        $this->putIn('A1', 5);
        $stock = $this->forSale();
        $this->client->disableReboot();
        $events = self::getContainer()->get(EventDispatcherInterface::class);
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->addListener(StockChangedEvent::class, static fn (): never => throw new \RuntimeException('Interrupted.'));
        $shelves = self::getContainer()->get(Shelves::class);
        $place = $this->em->getRepository(Place::class)->findOneBy([
            'code' => 'A1',
        ]);
        self::assertInstanceOf(Shelves::class, $shelves);
        self::assertInstanceOf(Place::class, $place);

        try {
            $shelves->count($place, $this->small, 2);
            self::fail('It should be interrupted.');
        } catch (\RuntimeException $interruption) {
            self::assertSame('Interrupted.', $interruption->getMessage());
        }

        $connection = $this->em->getConnection();
        self::assertSame([5, $stock, 1], [
            (int) $connection->fetchOne('SELECT units FROM hive_warehouse_goods'),
            (int) $connection->fetchOne('SELECT on_hand FROM hive_catalog_stock WHERE item_id = ?', [$this->small]),
            (int) $connection->fetchOne('SELECT COUNT(*) FROM hive_warehouse_moves'),
        ]);
    }

    public function testCountingTheSameNumberChangesNothing(): void
    {
        $this->stock(10);
        $this->places('A1', '');
        $this->putIn('A1', 5);
        $stock = $this->forSale();

        $this->ask('POST', '/goods/count', [
            'place' => 'A1',
            'item' => $this->small,
            'units' => 5,
        ]);

        self::assertSame($stock, $this->forSale());
        self::assertSame(['received'], array_column($this->ask('GET', '/products/' . $this->small)['moves'], 'kind'));
    }

    public function testWhatIsSentLeavesThePlacesForPickingFirstAndComesBackWhenItIsUndone(): void
    {
        $this->stock(10);
        $this->places('B1', '', true);
        $this->places('C1', '');
        $this->putIn('B1', 5);
        $this->putIn('C1', 1);
        self::assertSame([
            $this->small => 'C1',
        ], $this->shelfPlaces()->of([$this->small]));

        $this->checkout();
        $order = $this->paidOrder(3);
        self::assertSame(3, $this->ask('GET', '?search=TS-0')['products'][0]['toSend']);
        $this->handling()->move($order->getId(), FulfilmentState::Sent);
        $this->em->flush();
        self::assertSame([
            'B1' => 3,
        ], $this->onShelves());

        $this->handling()->move($order->getId(), FulfilmentState::Open);
        $this->em->flush();
        self::assertEquals([
            'B1' => 5,
            'C1' => 1,
        ], $this->onShelves());
        $this->handling()->sendPart($order->getId(), [
            'TS-0' => 1,
        ]);
        $this->em->flush();
        self::assertSame([
            'B1' => 5,
        ], $this->onShelves());
    }

    public function testABoxOfAnotherShopTakesItsGoodsOffTheShelfOnce(): void
    {
        $this->places('A1', 'A2');
        $this->putIn('A2', 5);
        $events = self::getContainer()->get(EventDispatcherInterface::class);
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new BoxSentEvent('woocommerce:7', '#7', [
            $this->small => 2,
        ]));
        // Our own shop says itself what left, so its box does not count twice.
        $events->dispatch(new BoxSentEvent('shop:1', 'R-1', [
            $this->small => 2,
        ]));
        $this->em->flush();

        self::assertSame([
            'A2' => 3,
        ], $this->onShelves());
        self::assertSame(['#7', null], array_column($this->ask('GET', '/products/' . $this->small)['moves'], 'order'));
    }

    public function testMistakesAreSaidPlainly(): void
    {
        $this->places('A1', '');
        foreach ([
            ['/places', [
                'from' => 'a1',
            ], 'code'],
            ['/places', [
                'from' => ' ',
            ], 'code'],
            ['/places', [
                'from' => 'A1',
                'to' => 'B9',
            ], 'to'],
            ['/places', [
                'from' => 'A1',
                'to' => 'A9999',
            ], 'to'],
            ['/goods/put-in', [
                'place' => 'Z9',
                'item' => $this->small,
                'units' => 1,
            ], 'place'],
            ['/goods/put-in', [
                'place' => 'A1',
                'item' => 'nothing',
                'units' => 1,
            ], 'item'],
            ['/goods/put-in', [
                'place' => 'A1',
                'item' => $this->small,
                'units' => 0,
            ], 'units'],
            ['/goods/move', [
                'from' => 'A1',
                'to' => 'A1',
                'item' => $this->small,
                'units' => 1,
            ], 'to'],
            ['/goods/count', [
                'place' => 'A1',
                'item' => $this->small,
            ], 'units'],
        ] as [$path, $body, $field]) {
            self::assertSame($field, $this->ask('POST', $path, $body, 422)['property'], $path);
        }
    }

    public function testAPlaceIsRenamedAndRemovedOnceItIsEmpty(): void
    {
        $this->places('A1', 'A2');
        $id = $this->ask('GET')['places'][0]['id'];
        $this->putIn('A1', 1);
        self::assertStringContainsString('A1', $this->ask('DELETE', '/places/' . $id, [], 422)['message']);
        $this->ask('PUT', '/places/' . $id, [
            'code' => 'A2',
        ], 422);
        $this->ask('PUT', '/places/' . $id, [
            'code' => 'D4',
            'reserve' => true,
        ]);
        $this->ask('POST', '/goods/count', [
            'place' => 'D4',
            'item' => $this->small,
            'units' => 0,
        ]);
        $this->ask('DELETE', '/places/' . $id);
        self::assertSame(['A2'], array_column($this->ask('GET')['places'], 'code'));
        $this->expectLoggedErrors('/NotFoundHttpException/');
        $this->ask('DELETE', '/places/' . $id, [], 404);
    }

    public function testStickersForTheShelves(): void
    {
        $this->places('A1-01', 'A1-03');
        $this->client->request('GET', self::URL . '/labels?search=A1-0');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, 'svg[aria-label]');
        self::assertSelectorTextContains('strong', 'A1-01');
    }

    private function places(string $from, string $to, bool $reserve = false): void
    {
        $this->ask('POST', '/places', [
            'from' => $from,
            'to' => $to,
            'reserve' => $reserve,
        ]);
    }

    private function putIn(string $place, int $units, bool $new = true): void
    {
        $this->ask('POST', '/goods/put-in', [
            'place' => $place,
            'item' => $this->small,
            'units' => $units,
            'new' => $new,
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function onShelves(): array
    {
        return array_column($this->ask('GET', '?search=TS-0')['products'][0]['places'], 'units', 'code');
    }

    private function forSale(): int
    {
        $stock = self::getContainer()->get('test.' . StockInterface::class);
        self::assertInstanceOf(StockInterface::class, $stock);

        return (int) $stock->onHand($this->small);
    }

    private function shelfPlaces(): ShelfPlacesInterface
    {
        $places = self::getContainer()->get('test.' . ShelfPlacesInterface::class);
        self::assertInstanceOf(ShelfPlacesInterface::class, $places);

        return $places;
    }

    private function handling(): OrderHandlingInterface
    {
        $handling = self::getContainer()->get(OrderHandlingInterface::class);
        self::assertInstanceOf(OrderHandlingInterface::class, $handling);

        return $handling;
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function ask(string $method, string $path = '', array $body = [], ?int $status = null): array
    {
        $this->client->jsonRequest($method, self::URL . $path, $body);
        $status === null ? self::assertResponseIsSuccessful() : self::assertResponseStatusCodeSame($status);

        return (array) json_decode((string) $this->client->getResponse()->getContent() ?: '[]', true);
    }
}
