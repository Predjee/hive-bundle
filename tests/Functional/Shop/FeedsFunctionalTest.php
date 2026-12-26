<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Message\SetStockMessage;
use Yiggle\Hive\Catalog\Application\Feed\StockFeedInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Repository\ItemFeedRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\FedFieldsVisitor;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\FormFields;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductFormMetadataLoader;
use Yiggle\Hive\Ordering\Application\Connection\OrdersElsewhereInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Price\PriceFeedInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Tests\Kernel\ShopConnectedTestKernel;
use Yiggle\Hive\Tests\Support\Bridge\OutsideOrders;

/**
 * Stock, prices and handling that another system keeps up to date, while the bundle's shop sells.
 */
final class FeedsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string SYSTEM = 'Back office';

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopConnectedTestKernel::class;
    }

    public function testStockIsACopyThatEditorsReadAndTheShopSellsFrom(): void
    {
        $report = $this->recount([
            'TS-0' => 3,
            'TS-1' => -2,
            'TS-9' => 5,
        ]);
        self::assertSame([2, 0, ['TS-9']], [$report->changed, $report->unchanged, $report->unknown]);
        self::assertSame(3, $this->onHand());
        self::assertSame([0, 2], [$this->recount([
            'TS-0' => 3,
            'TS-1' => 0,
        ])->changed, $this->recount([
            'TS-0' => 3,
            'TS-1' => 0,
        ])->unchanged]);

        $this->sell(2);
        self::assertSame(1, $this->onHand());

        $this->dispatch(new SetStockMessage($this->small, 1));
        try {
            $this->dispatch(new SetStockMessage($this->small, 9));
            self::fail('Another system keeps the stock.');
        } catch (CatalogRuleViolation|HandlerFailedException) {
        }
        self::assertSame(2, $this->service(StockFeedInterface::class)->release(self::SYSTEM));
        $this->dispatch(new SetStockMessage($this->small, 9));
        $this->em->flush();
        self::assertSame(9, $this->onHand());
    }

    public function testACountFromBeforeAnOrderWasKnownThereDoesNotSellTheSameUnitsTwice(): void
    {
        $this->recount([
            'TS-0' => 3,
        ]);
        $this->office()->down = true;
        $countedBefore = new \DateTimeImmutable('-1 minute');
        $this->sell(2);

        $this->recount([
            'TS-0' => 3,
        ]);
        self::assertSame(1, $this->onHand(), 'The system does not know the order at all.');

        $this->office()->down = false;
        $this->retry();
        $this->recount([
            'TS-0' => 3,
        ], $countedBefore);
        self::assertSame(1, $this->onHand(), 'It was counted before the order arrived.');

        $this->recount([
            'TS-0' => 1,
        ], new \DateTimeImmutable('+1 minute'));
        self::assertSame(1, $this->onHand());
    }

    public function testPricesAreThoseOfTheShopAndReadOnlyForEditors(): void
    {
        $prices = $this->service(PriceFeedInterface::class);
        $report = $prices->reprice(self::SYSTEM, [
            'TS-0' => 1750,
        ]);
        self::assertSame(1, $report->changed);
        $this->open($this->small);
        self::assertSelectorTextContains('.hive-catalog-price', '€17.50');
        self::assertSame(1, $prices->reprice(self::SYSTEM, [
            'TS-0' => 1750,
        ])->unchanged);

        self::assertSame([true, false], [$this->locked()['shopPrice'], $this->locked()['stock']]);
        $prices->reprice(self::SYSTEM, [
            'TS-0' => null,
        ]);
        $this->open($this->small);
        self::assertSelectorTextContains('.hive-catalog-price', '€20.00', 'Without a price of its own a variant costs what the product does.');
        self::assertSame(1, $prices->release(self::SYSTEM));
        self::assertFalse($this->locked()['shopPrice']);
    }

    public function testTheOtherSystemReportsAnOrderAsSentByItsOwnNumber(): void
    {
        $this->sell(1);
        $orderId = $this->service(OrdersElsewhereInterface::class)->orderIdOf(self::SYSTEM, 'B-1');
        self::assertSame($this->onlyOrder()->getId(), $orderId);
        self::assertNull($this->service(OrdersElsewhereInterface::class)->orderIdOf('Another', 'B-1'));

        $handling = $this->service(OrderHandlingInterface::class);
        self::assertTrue($handling->move($orderId, FulfilmentState::Sent, 'https://track.example.test/3S1'));
        self::assertEmailCount(1);
        self::assertFalse($handling->move($orderId, FulfilmentState::Sent, 'https://track.example.test/3S1'), 'A webhook may come twice.');
        self::assertEmailCount(1);
    }

    private function sell(int $units): void
    {
        $this->checkout();
        $this->fillCart($units);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
    }

    private function retry(): void
    {
        $this->em->createQuery('UPDATE ' . \Yiggle\Hive\Ordering\Domain\Model\OrderHandover::class . ' h SET h.nextTryAt = :past')->setParameter('past', new \DateTimeImmutable('-1 minute'))->execute();
        $handler = self::getContainer()->get('test.tell_other_systems');
        self::assertInstanceOf(\Yiggle\Hive\Ordering\Application\Handover\MessageHandler\TellOtherSystemsHandler::class, $handler);
        $handler(new \Yiggle\Hive\Ordering\Application\Handover\Message\TellOtherSystems());
    }

    /**
     * @param array<string, int> $units
     */
    private function recount(array $units, ?\DateTimeImmutable $at = null): \Yiggle\Hive\Catalog\Application\Feed\FeedReport
    {
        return $this->service(StockFeedInterface::class)->recount(self::SYSTEM, $units, $at ?? new \DateTimeImmutable());
    }

    private function onHand(): ?int
    {
        $this->em->clear();

        return $this->service(StockInterface::class)->onHand($this->small);
    }

    private function office(): OutsideOrders
    {
        return $this->service(OutsideOrders::class);
    }

    /**
     * @return array<string, bool> by field of a variant
     */
    private function locked(): array
    {
        $options = [
            'id' => $this->shirt->getId(),
        ];
        $form = $this->service(ProductFormMetadataLoader::class)->getMetadata(CatalogAdminKeys::FORM_PRODUCT, 'en', $options);
        self::assertNotNull($form);
        new FedFieldsVisitor($this->service(ItemFeedRepositoryInterface::class), $this->service(ProductRepositoryInterface::class), $this->service(TranslatorInterface::class))->visitFormMetadata($form, 'en', $options);
        $locked = [];
        foreach (FormFields::in($form->getItems()) as $field) {
            foreach ($field->getName() === 'variants' ? $field->getTypes() : [] as $block) {
                foreach (FormFields::in($block->getItems()) as $inner) {
                    $locked[$inner->getName()] = $inner->getDisabledCondition() === 'true';
                }
            }
        }

        return $locked;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $container = self::getContainer();
        $service = $container->get($container->has('test.' . $id) ? 'test.' . $id : $id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
