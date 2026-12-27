<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Yiggle\Hive\Catalog\Application\Feed\ItemFeedsInterface;
use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Set\SetPartsInterface;
use Yiggle\Hive\Catalog\Application\View\ProductIdentity;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Catalog\Application\Website\ProductCollectionsInterface;
use Yiggle\Hive\Catalog\Domain\Model\CompletenessScore;
use Yiggle\Hive\Shop\Application\Cart\ItemStock;
use Yiggle\Hive\Shop\Application\Cart\SellableItems;
use Yiggle\Hive\Shop\Application\Price\Agreements;
use Yiggle\Hive\Shop\Application\Price\AssistedBuyerInterface;
use Yiggle\Hive\Shop\Application\Price\Coverage;
use Yiggle\Hive\Shop\Application\Price\NoBuyerGroups;
use Yiggle\Hive\Shop\Application\Price\Prices;
use Yiggle\Hive\Shop\Application\Price\VisitorGroups;
use Yiggle\Hive\Shop\Application\Stock\LaterDelivery;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Application\Stock\UnitsLeft;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\PriceHistory;
use Yiggle\Hive\Shop\Domain\Repository\PriceAgreementRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;
use Yiggle\Hive\Tests\Support\Shop\InMemoryStock;
use Yiggle\Hive\Tests\Support\Submission\InMemoryReservations;

/**
 * The shop sells whatever the catalogue's public ports name, without its tables.
 */
final class SellableItemsTest extends TestCase
{
    public function testItSellsProductsAndVariantsOfAnotherSource(): void
    {
        $large = self::view('shirt', 'shirt-l', true);
        $items = $this->items([
            'mug' => self::view('mug', null, true),
            'shirt' => self::view('shirt', null, true, [$large, self::view('shirt', 'shirt-s', false)]),
        ]);

        $sold = $items->ofProducts(['mug', 'shirt', 'gone'], 'en');

        self::assertSame(['mug', 'shirt-l'], array_keys($sold));
        self::assertSame([1250, 4], [$sold['mug']->price->minor, $sold['mug']->left]);
        self::assertSame($large, $sold['shirt-l']->shown);
        self::assertNull($items->one('shirt', 'shirt-s', 'en'), 'A variant that is switched off is not for sale.');
    }

    /**
     * @param array<string, ProductView> $products
     */
    private function items(array $products): SellableItems
    {
        $source = self::createStub(ProductViewsInterface::class);
        $source->method('ofProducts')->willReturnCallback(static fn (array $ids): array => array_intersect_key($products, array_flip($ids)));
        $clock = new MockClock('2027-05-01 12:00');
        $prices = self::createStub(PriceRepositoryInterface::class);
        $prices->method('histories')->willReturnCallback(static fn (array $ids): array => array_combine($ids, array_map(static fn (string $id): PriceHistory => new PriceHistory($id, [new Price($id, $id, 'EUR', 1250, new \DateTimeImmutable('2027-01-01'))], 30), $ids)));

        $current = new Prices($prices, $clock, self::createStub(OfferChangesInterface::class), self::createStub(ItemFeedsInterface::class), 'EUR');

        $stock = new InMemoryStock([
            'mug' => 4,
        ]);

        return new SellableItems(
            $source,
            $current,
            new Agreements(self::createStub(PriceAgreementRepositoryInterface::class), new Coverage(self::createStub(ProductCollectionsInterface::class), new VisitorGroups(new NoBuyerGroups(), self::createStub(AssistedBuyerInterface::class))), $current),
            new ItemStock(new ShopAvailability($stock, new InMemoryReservations(), self::createStub(SubmissionRepositoryInterface::class), $clock, new LaterDelivery($this->createStub(TermsRepositoryInterface::class), $this->createStub(ProductDirectoryInterface::class)), new UnitsLeft($stock, new InMemoryReservations(), self::noSets(), $clock)), new LaterDelivery($this->createStub(TermsRepositoryInterface::class), $this->createStub(ProductDirectoryInterface::class))),
            $clock,
        );
    }

    /**
     * @param list<ProductView> $variants
     */
    private static function view(string $productId, ?string $variantId, bool $enabled, array $variants = []): ProductView
    {
        return new ProductView(new ProductIdentity($productId, $variantId, 'any', null, $enabled, $productId === 'shirt' ? ['size'] : []), 'en', new CompletenessScore(1, 1, true), [], $variants);
    }

    private static function noSets(): SetPartsInterface
    {
        $sets = self::createStub(SetPartsInterface::class);
        $sets->method('withParts')->willReturnArgument(0);

        return $sets;
    }
}
