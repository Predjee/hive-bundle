<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Tests\Support\Shared\QueryCounter;

/**
 * What a visitor can do to the shop with a cart that is too much.
 */
final class CartLimitsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testALongCartTakesNoMoreQueriesPerProduct(): void
    {
        $this->fillWith(2);
        $few = $this->queriesOfTheCart();
        $this->fillWith(10);

        self::assertLessThanOrEqual($few, $this->queriesOfTheCart());
    }

    public function testAnOrderNoColumnCanHoldIsRefused(): void
    {
        $this->checkout();
        $this->price($this->small, 200_000_000);
        $this->fillCart(6);
        $this->toCheckout();
        $this->customer();
        $this->order();

        self::assertSelectorTextContains('body', 'This order is too large to place online.');
        self::assertSame(0, $this->em->getRepository(Order::class)->count());
    }

    public function testAPaidOrderKeepsItsUnitsWhenTheVisitorOrdersAgainAtThatMoment(): void
    {
        $this->checkout();
        $this->stock(5);
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $availability = self::getContainer()->get('test.shop_availability');
        self::assertInstanceOf(ShopAvailability::class, $availability);

        $availability->releaseHold($this->onlyOrder()->getSubmission()->getUuid());

        self::assertSame(3, $availability->left(ShopAvailability::reference($this->small)));
    }

    private function fillWith(int $products): void
    {
        $size = $this->shirt->getProductType()->getAxes()[0]->getAttribute()->getChoices()[0]->getId();
        for ($i = 0; $i < $products; ++$i) {
            $product = $this->dispatch(new CreateProductMessage($this->shirt->getProductType()->getId(), ProductChange::of([
                'sku' => uniqid('P'),
                'values' => [
                    'name' => 'Plain ' . $i,
                ],
                'variants' => [[
                    'sku' => uniqid('V'),
                    'values' => [
                        'size' => $size,
                    ],
                ]],
            ], 'en')));
            self::assertInstanceOf(Product::class, $product);
            $this->em->persist(new Price($product->getId(), $product->getId(), 'EUR', 1000, new \DateTimeImmutable('-1 hour')));
            $this->em->flush();
            $this->client->request('POST', '/_hive/en/cart/add', [
                'product' => $product->getId(),
                'item' => $product->getVariants()[0]->getId(),
                'units' => '1',
            ]);
            self::assertResponseRedirects();
        }
    }

    private function queriesOfTheCart(): int
    {
        $this->em->clear();
        QueryCounter::reset();
        $this->client->request('GET', '/_hive/en/cart');
        self::assertResponseIsSuccessful();

        return QueryCounter::count();
    }
}
