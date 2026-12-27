<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Set\SetFields;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Stock;

final class SetFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private Product $box;

    private Product $cap;

    public function testASetSellsItsParts(): void
    {
        $this->checkout();
        $this->makeSet();

        $this->client->request('GET', '/test-catalog/products/' . $this->box->getId());
        self::assertSelectorTextContains('.hive-catalog-set', 'In this set');
        self::assertSame(['2 × Cap', 'Classic · S'], $this->client->getCrawler()->filter('.hive-catalog-set__parts li')->each(static fn ($part): string => trim((string) preg_replace('/\s+/u', ' ', $part->text()))));
        self::assertStringContainsString('Bought separately €50.00. You save €10.00.', (string) $this->client->getCrawler()->text());

        $this->client->submitForm('Add to cart', [
            'units' => '9',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-shop-notice', 'no more than 2 of Gift box');
        $this->toCheckout();
        $this->customer();
        $this->order();
        self::assertSame(1, $this->left($this->cap->getId()), 'Nobody else gets the caps in a set that waits for its payment.');
        $this->pay('Paid');

        $line = [...$this->onlyOrder()->getLines()][0];
        self::assertSame("2 × Cap\nClassic · S", $line->getContents());
        self::assertSame([1, 1, 0], [$this->onHand($this->cap->getId()), $this->onHand($this->small), $this->onHand($this->box->getId())]);

        $this->client->request('GET', '/test-catalog/products/' . $this->box->getId());
        self::assertSelectorNotExists('.hive-shop-order');
    }

    public function testASetHoldsProductsThatAreThere(): void
    {
        $this->makeSet();
        foreach ([
            'NO-SUCH' => 'yiggle_hive.catalog.set.unknown',
            'BOX' => 'yiggle_hive.catalog.set.nested',
        ] as $sku => $why) {
            try {
                $this->fields()->write($this->box->getId(), $this->box->getId(), [
                    SetFields::PARTS => $sku,
                ], 'en');
                self::fail($sku);
            } catch (CatalogRuleViolation $refused) {
                self::assertSame($why, $refused->getMessage());
            }
        }
        self::assertSame("2 x CAP\n1 x TS-0", $this->fields()->read($this->box->getId(), [$this->box->getId()], 'en')[$this->box->getId()][SetFields::PARTS]);
    }

    private function makeSet(): void
    {
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Gift',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->cap = $this->product($type, 'CAP', 'Cap', 1500);
        $this->box = $this->product($type, 'BOX', 'Gift box', 4000);
        $this->em->persist(Stock::count($this->cap, null, 5));
        $this->stock(3);
        $this->fields()->write($this->box->getId(), $this->box->getId(), [
            SetFields::PARTS => "2 x CAP\nTS-0",
        ], 'en');
        $this->em->flush();
        $this->em->clear();
    }

    private function product(ProductType $type, string $sku, string $name, int $price): Product
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => $sku,
            'values' => [
                'name' => $name,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->price($product->getId(), $price);

        return $product;
    }

    private function fields(): SetFields
    {
        $fields = self::getContainer()->get(SetFields::class);
        self::assertInstanceOf(SetFields::class, $fields);

        return $fields;
    }

    private function left(string $itemId): ?int
    {
        $units = self::getContainer()->get(\Yiggle\Hive\Shop\Application\Stock\UnitsLeft::class);
        self::assertInstanceOf(\Yiggle\Hive\Shop\Application\Stock\UnitsLeft::class, $units);

        return $units->of([$itemId])[$itemId] ?? null;
    }

    private function onHand(string $itemId): ?int
    {
        $stock = self::getContainer()->get(StockInterface::class);
        self::assertInstanceOf(StockInterface::class, $stock);

        return $stock->onHand($itemId);
    }
}
