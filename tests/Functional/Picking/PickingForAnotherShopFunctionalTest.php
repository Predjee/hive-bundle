<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Picking;

use Yiggle\Hive\Picking\Domain\Model\ShelfPlace;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\PickingForTwoShopsTestKernel;
use Yiggle\Hive\Tests\Support\Picking\OrdersOfAnotherShop;

final class PickingForAnotherShopFunctionalTest extends ShopFunctionalTestCase
{
    private const string URL = '/admin/api/hive/picking';

    private OrdersOfAnotherShop $elsewhere;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $elsewhere = self::getContainer()->get(OrdersOfAnotherShop::class);
        self::assertInstanceOf(OrdersOfAnotherShop::class, $elsewhere);
        $this->elsewhere = $elsewhere;
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return PickingForTwoShopsTestKernel::class;
    }

    public function testOrdersOfAnotherShopArePickedWithWhatOurCatalogueKnows(): void
    {
        $this->em->persist(new ShelfPlace($this->shirt->getId(), $this->shirt->getId(), 'B-02'));
        $this->em->flush();
        self::assertSame([['elsewhere:7', 'WEB-7', 'Ann'], ['elsewhere:8', 'WEB-8', 'Ann']], array_map(static fn (array $order): array => [$order['id'], $order['reference'], $order['customer']], $this->ask('GET')['waiting']));

        $id = $this->ask('POST', '', [
            'orders' => ['elsewhere:8', 'elsewhere:7'],
        ])['id'];
        $round = $this->ask('GET', '/' . $id);
        self::assertSame(['WEB-7', 'WEB-8'], array_column($round['orders'], 'reference'));
        self::assertSame([['B-02', 'Shirt of theirs', null], ['C-09', 'Mug', '871']], array_map(static fn (array $stop): array => [$stop['place'], $stop['label'], $stop['barcode']], $round['products']));
        self::assertSame('https://elsewhere.test/mug.jpg', $round['products'][1]['picture']);

        $this->client->request('GET', self::URL . '/' . $id . '/packing-slips');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('address', 'Main Street 1');
        self::assertSelectorTextContains('strong', 'For Ann');

        $this->pick($id, $round['products'][1]['key'], 2, true);
        $answer = $this->ask('POST', '/' . $id . '/orders/elsewhere:8/packed', [], 422);
        self::assertSame('The other shop sends an order in one go.', $answer['message']);
        $this->pick($id, $round['products'][1]['key'], 3);
        $this->ask('POST', '/' . $id . '/orders/elsewhere:8/packed', [
            'trackingUrl' => 'https://post.test/8',
        ]);
        self::assertSame([[
            81 => 3,
        ], 'https://post.test/8'], [$this->elsewhere->sent['8']->units, $this->elsewhere->sent['8']->trackingUrl]);
        self::assertSame([], $this->ask('GET')['waiting']);
    }

    public function testARoundGoesOnWhileTheOtherShopIsSilent(): void
    {
        $id = $this->ask('POST', '', [
            'orders' => ['elsewhere:7'],
        ])['id'];
        $this->elsewhere->answers = false;

        self::assertSame(['The other shop'], $this->ask('GET')['silent']);
        $round = $this->ask('GET', '/' . $id);
        self::assertFalse($round['orders'][0]['ended'], 'Nobody puts the goods back because a website is down.');
        self::assertTrue($this->pick($id, $round['products'][0]['key'], 2)['orders'][0]['complete']);
        self::assertStringContainsString('The other shop', $this->ask('POST', '', [
            'orders' => ['elsewhere:8'],
        ], 422)['message']);
    }

    /**
     * @return array<string, mixed>
     */
    private function pick(string $id, string $product, int $units, bool $noMore = false): array
    {
        return $this->ask('POST', '/' . $id . '/picked', [
            'product' => $product,
            'units' => $units,
            'noMore' => $noMore,
        ]);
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

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
