<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\AdjustStockMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CopyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\GenerateVariantsMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\SetStockMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductRestore;
use Yiggle\Hive\Catalog\Application\Product\ProductSnapshots;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Event\StockChangedEvent;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\NotEnoughStock;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * Stock is counted per product without variants or per variant, and goes with the product through trash and copies.
 */
final class StockFunctionalTest extends CatalogFunctionalTestCase
{
    /**
     * @var list<StockChangedEvent>
     */
    private array $events = [];

    protected function setUp(): void
    {
        parent::setUp();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(StockChangedEvent::class, function (StockChangedEvent $event): void {
            $this->events[] = $event;
        });
    }

    public function testAProductIsCountedSetAddedToAndTakenFromButNeverBelowZero(): void
    {
        $poster = $this->product($this->type('Poster'), 'POSTER');

        self::assertNull($this->stock()->onHand($poster->getId()), 'Not counted until a count is given.');
        $this->dispatch(new SetStockMessage($poster->getId(), 5));
        self::assertSame(8, $this->dispatch(new AdjustStockMessage($poster->getId(), 3)));
        $this->stock()->take($poster->getId(), 8);
        self::assertSame(0, $this->stock()->onHand($poster->getId()));

        $this->expectException(NotEnoughStock::class);
        try {
            $this->stock()->take($poster->getId(), 1);
        } finally {
            self::assertSame([[null, 5], [5, 8], [8, 0]], array_map(static fn (StockChangedEvent $event): array => [$event->previous, $event->onHand], $this->events));
        }
    }

    public function testAnItemThatIsNotCountedIsAlwaysAvailable(): void
    {
        $poster = $this->product($this->type('Poster'), 'POSTER');

        $this->stock()->take($poster->getId(), 100);
        self::assertNull($this->stock()->onHand($poster->getId()));
        $this->dispatch(new SetStockMessage($poster->getId(), 2));
        $this->dispatch(new SetStockMessage($poster->getId(), null));
        self::assertNull($this->stock()->onHand($poster->getId()), 'An empty count stops counting.');

        $this->expectException(CatalogRuleViolation::class);
        $this->dispatch(new AdjustStockMessage($poster->getId(), 1));
    }

    public function testAProductWithVariantsIsCountedPerVariant(): void
    {
        $shirt = $this->shirt();
        [$small, $medium] = $shirt->getVariants();
        $this->dispatch(new SetStockMessage($small->getId(), 4));
        $this->dispatch(new SetStockMessage($medium->getId(), 6));

        try {
            $this->dispatch(new SetStockMessage($shirt->getId(), 10));
            self::fail('The product itself has no stock when its variants are sold.');
        } catch (CatalogRuleViolation) {
        }

        self::assertSame([
            $small->getId() => 4,
            $medium->getId() => 6,
        ], $this->repository()->ofProduct($shirt->getId()));
    }

    public function testACopyStartsUncountedAndARestoredProductGetsItsCountsBack(): void
    {
        $shirt = $this->shirt();
        [$small] = $shirt->getVariants();
        $this->dispatch(new SetStockMessage($small->getId(), 4));
        $copy = $this->dispatch(new CopyProductMessage($shirt->getId(), 'TS2', true, 'en'));
        self::assertInstanceOf(Product::class, $copy);
        self::assertSame([], $this->repository()->ofProduct($copy->getId()));

        $snapshots = self::getContainer()->get(ProductSnapshots::class);
        self::assertInstanceOf(ProductSnapshots::class, $snapshots);
        $snapshot = json_decode((string) json_encode([
            ...$snapshots->take($shirt),
            ProductRestore::STOCK => $this->repository()->ofProduct($shirt->getId()),
        ]), true);
        self::assertIsArray($snapshot);
        $this->dispatch(new RemoveProductMessage($shirt->getId()));
        // The database takes the counts along with the product; SQLite here does not enforce foreign keys.
        $this->em->getConnection()->executeStatement('DELETE FROM hive_catalog_stock WHERE product_id = ?', [$shirt->getId()]);
        $this->em->clear();

        $restore = self::getContainer()->get(ProductRestore::class);
        self::assertInstanceOf(ProductRestore::class, $restore);
        $restore->restore($snapshot);
        $this->em->flush();

        self::assertSame([
            $small->getId() => 4,
        ], $this->repository()->ofProduct($shirt->getId()));
    }

    private function shirt(): Product
    {
        $size = $this->dispatch($this->createAttribute([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ], [
                'label' => 'M',
            ]],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $size);
        $type = $this->type('T-shirt', [[
            'attribute' => $size->getId(),
            'mode' => 'per_variant',
        ]], [$size->getId()]);
        $shirt = $this->product($type, 'TS');
        $this->dispatch(new GenerateVariantsMessage($shirt->getId(), [
            'size' => ['s', 'm'],
        ], '{sku}-{axes}'));
        $this->em->refresh($shirt);

        return $shirt;
    }

    /**
     * @param list<array<string, string>> $attributes
     * @param list<string>                $axes
     */
    private function type(string $label, array $attributes = [], array $axes = []): ProductType
    {
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => $label,
            'attributes' => $attributes,
            'axes' => $axes,
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);

        return $type;
    }

    private function product(ProductType $type, string $sku): Product
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => $sku,
            'values' => [
                'name' => $sku,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product;
    }

    private function stock(): StockInterface
    {
        $stock = self::getContainer()->get(StockInterface::class);
        self::assertInstanceOf(StockInterface::class, $stock);

        return $stock;
    }

    private function repository(): StockRepositoryInterface
    {
        $repository = self::getContainer()->get(StockRepositoryInterface::class);
        self::assertInstanceOf(StockRepositoryInterface::class, $repository);

        return $repository;
    }
}
