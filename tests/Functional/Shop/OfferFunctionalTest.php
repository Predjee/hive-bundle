<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * What a visitor reads as the price: a T-shirt in two sizes.
 */
final class OfferFunctionalTest extends ShopFunctionalTestCase
{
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

        self::assertSame('Instead of €25.00 €20.00 Lowest price of the last 30 days: €25.00 incl. VAT', $this->shown());
        self::assertSelectorExists('.hive-catalog-price.is-reduced');
    }

    public function testWithoutAPriceNothingIsOffered(): void
    {
        $this->open();

        self::assertSelectorNotExists('.hive-catalog-price');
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
        self::assertSelectorCount(3, '.hive-catalog-card .hive-catalog-price');
    }

    private function shown(): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter('.hive-catalog-price')->text()));
    }
}
