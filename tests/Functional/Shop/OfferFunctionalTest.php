<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Tests\Functional\Catalog\CatalogFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\ShopTestKernel;

/**
 * What a visitor reads as the price: a T-shirt in two sizes.
 */
final class OfferFunctionalTest extends CatalogFunctionalTestCase
{
    private Product $shirt;

    protected function setUp(): void
    {
        parent::setUp();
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
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $shirt = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Classic',
            ],
            'variants' => array_map(static fn (int $index): array => [
                'sku' => 'TS-' . $index,
                'values' => [
                    'size' => $size->getChoices()[$index]->getId(),
                ],
            ], [0, 1]),
        ], 'en')));
        self::assertInstanceOf(Product::class, $shirt);
        $this->shirt = $shirt;
    }

    public function testAPriceForAllIsShownWithVatAndToSearchEngines(): void
    {
        $this->price($this->shirt->getId(), 2000);

        $this->open();

        self::assertSame('€20.00 incl. VAT', $this->shown());
        self::assertStringContainsString('"price":"20.00","priceCurrency":"EUR"', (string) $this->client->getResponse()->getContent());
    }

    public function testVariantsThatDifferShowFromWhichPriceAndTheirOwnOnceChosen(): void
    {
        $large = $this->shirt->getVariants()[1]->getId();
        $this->price($this->shirt->getId(), 2000);
        $this->price($large, 2500);

        $this->open();
        self::assertSame('From €20.00 incl. VAT', $this->shown());
        self::assertStringContainsString('"@type":"AggregateOffer","lowPrice":"20.00"', (string) $this->client->getResponse()->getContent());

        $this->open($large);
        self::assertSame('€25.00 incl. VAT', $this->shown());
    }

    public function testAReductionNamesTheLowestPriceOfTheThirtyDaysBeforeIt(): void
    {
        $this->price($this->shirt->getId(), 3000, '-60 days');
        $this->price($this->shirt->getId(), 2500, '-20 days');
        $this->price($this->shirt->getId(), 2800, '-10 days');
        $this->price($this->shirt->getId(), 2000, '-1 day');

        $this->open();

        self::assertSame('€20.00 Lowest price of the last 30 days: €25.00 incl. VAT', $this->shown());
        self::assertSelectorExists('.hive-shop-price.is-reduced');
    }

    public function testWithoutAPriceNothingIsOffered(): void
    {
        $this->open();

        self::assertSelectorNotExists('.hive-shop-price');
        self::assertStringNotContainsString('priceCurrency', (string) $this->client->getResponse()->getContent());
    }

    public function testAShopForBusinessesShowsPricesWithoutVat(): void
    {
        $this->price($this->shirt->getId(), 2000);
        $settings = new ShopSettings();
        $settings->changeTax($settings->tax()->withCustomers(Buyers::Businesses, $settings->tax()->salesRegion()));
        $this->em->persist($settings);
        $this->em->flush();

        $this->open();

        self::assertSame('€20.00 excl. VAT', $this->shown());
    }

    public function testEachCardOfAListHasItsPriceAndOneWithoutAPriceHasNone(): void
    {
        $ids = [$this->shirt->getId()];
        foreach (['A', 'B', 'C'] as $sku) {
            $product = $this->dispatch(new CreateProductMessage($this->shirt->getProductType()->getId(), ProductChange::of([
                'sku' => $sku,
                'values' => [
                    'name' => 'Shirt ' . $sku,
                ],
                'variants' => [[
                    'sku' => $sku . '-1',
                    'values' => [
                        'size' => $this->shirt->getProductType()->getAxes()[0]->getAttribute()->getChoices()[0]->getId(),
                    ],
                ]],
            ], 'en')));
            self::assertInstanceOf(Product::class, $product);
            $ids[] = $product->getId();
            $this->price($product->getId(), 1000);
        }
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Shirts',
            'products' => $ids,
        ]), 'en'));
        self::assertInstanceOf(Category::class, $category);

        $this->client->request('GET', '/test-catalog/categories/' . $category->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(3, '.hive-catalog-card .hive-shop-price');
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopTestKernel::class;
    }

    private function price(string $itemId, int $cents, string $since = '-1 hour'): void
    {
        $this->em->persist(new Price($this->shirt->getId() === $itemId || $this->isVariant($itemId) ? $this->shirt->getId() : $itemId, $itemId, 'EUR', $cents, new \DateTimeImmutable($since)));
        $this->em->flush();
    }

    private function isVariant(string $itemId): bool
    {
        return array_any($this->shirt->getVariants(), static fn (\Yiggle\Hive\Catalog\Domain\Model\Variant $variant): bool => $variant->getId() === $itemId);
    }

    private function open(?string $variantId = null): void
    {
        $this->client->request('GET', '/test-catalog/products/' . $this->shirt->getId() . ($variantId === null ? '' : '?variant=' . $variantId));
        self::assertResponseIsSuccessful();
    }

    private function shown(): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter('.hive-shop-price')->text()));
    }
}
