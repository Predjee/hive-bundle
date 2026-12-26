<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Stock;

/**
 * Brake discs that need pads: a customer who takes one is offered the other.
 */
final class CrossSellFunctionalTest extends ShopFunctionalTestCase
{
    private Product $pads;

    private Product $disc;

    protected function setUp(): void
    {
        parent::setUp();
        $goesWith = $this->dispatch($this->createAttribute([
            'label' => 'You also need',
            'type' => 'product',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $goesWith);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Part',
            'attributes' => [[
                'attribute' => $goesWith->getId(),
            ]],
        ]), 'en', new ProductTypeRolesInput(goesWithRole: $goesWith->getId())));
        self::assertInstanceOf(ProductType::class, $type);
        $this->pads = $this->part($type, 'Brake pads', []);
        $this->disc = $this->part($type, 'Brake disc', [$this->pads->getId(), $this->shirt->getId()]);
        $this->price($this->pads->getId(), 3500);
        $this->price($this->disc->getId(), 6000);
        $this->price($this->shirt->getId(), 2000);
        $this->em->clear();
    }

    public function testTheProductPageShowsWhatBelongsWithItAsProducts(): void
    {
        $this->client->request('GET', '/test-catalog/products/' . $this->disc->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.hive-catalog-linked__title', 'You also need');
        self::assertSame(['Brake pads €35.00', 'Classic €20.00'], $this->client->getCrawler()->filter('.hive-catalog-linked .hive-catalog-card')->each(static fn ($card): string => trim((string) preg_replace('/\s+/u', ' ', $card->text()))));
        self::assertSelectorNotExists('.hive-catalog-product__values');
    }

    public function testTheCartOffersItUntilItIsIn(): void
    {
        $this->client->request('GET', '/test-catalog/products/' . $this->disc->getId());
        $this->client->submitForm('Add to cart');
        $this->client->followRedirect();

        self::assertSelectorTextContains('.hive-cart__offers-title', 'Goes well with your order');
        self::assertSame(['Brake pads', 'Classic'], $this->offered());
        self::assertSelectorCount(1, '.hive-cart__offer form');

        $this->client->submitForm('Add');
        $this->client->followRedirect();

        self::assertSelectorTextContains('.hive-cart__total', '€95.00');
        self::assertSame(['Classic'], $this->offered());
    }

    public function testWhatIsSoldOutIsNotOffered(): void
    {
        $pads = $this->em->find(Product::class, $this->pads->getId());
        $shirt = $this->em->find(Product::class, $this->shirt->getId());
        self::assertNotNull($pads);
        self::assertNotNull($shirt);
        $this->em->persist(Stock::count($pads, null, 0));
        foreach ($shirt->getVariants() as $variant) {
            $this->em->persist(Stock::count($shirt, $variant, 0));
        }
        $this->em->flush();

        $this->client->request('GET', '/test-catalog/products/' . $this->disc->getId());
        $this->client->submitForm('Add to cart');
        $this->client->followRedirect();

        self::assertSelectorExists('.hive-cart__line');
        self::assertSelectorNotExists('.hive-cart__offers');
    }

    public function testAProductWithoutAPriceIsNeitherAvailableNorSoldOut(): void
    {
        $type = $this->em->find(ProductType::class, $this->disc->getProductType()->getId());
        self::assertNotNull($type);
        $car = $this->part($type, 'Hatchback', [$this->pads->getId()]);

        $this->client->request('GET', '/test-catalog/products/' . $car->getId());

        self::assertSelectorNotExists('.hive-catalog-product__available, .hive-catalog-product__sold-out');
        self::assertSelectorCount(1, '.hive-catalog-linked .hive-catalog-card');
    }

    /**
     * @return list<string>
     */
    private function offered(): array
    {
        return array_values($this->client->getCrawler()->filter('.hive-cart__offer .hive-cart__name')->extract(['_text']));
    }

    /**
     * @param list<string> $goesWith
     */
    private function part(ProductType $type, string $name, array $goesWith): Product
    {
        $part = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => strtoupper(strtr($name, ' ', '-')),
            'values' => [
                'name' => $name,
                'you_also_need' => $goesWith,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $part);

        return $part;
    }
}
