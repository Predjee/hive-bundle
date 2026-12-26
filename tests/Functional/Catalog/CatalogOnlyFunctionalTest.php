<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogColumns;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Tests\Kernel\CatalogOnlyTestKernel;

/**
 * A site that shows its products and sells nothing sees nothing about selling.
 */
final class CatalogOnlyFunctionalTest extends CatalogFunctionalTestCase
{
    #[\Override]
    protected static function getKernelClass(): string
    {
        return CatalogOnlyTestKernel::class;
    }

    public function testNobodyFillsInStock(): void
    {
        $use = self::getContainer()->get(StockUse::class);
        self::assertInstanceOf(StockUse::class, $use);
        self::assertFalse($use->entered);
        self::assertFalse($use->shown);

        $columns = self::getContainer()->get(CatalogColumns::class);
        self::assertInstanceOf(CatalogColumns::class, $columns);
        self::assertArrayNotHasKey('stock', $columns->all('en'));
        self::assertArrayHasKey('sku', $columns->all('en'));
    }

    public function testAProductPageShowsWhatItIsAndNotWhetherItCanBeOrdered(): void
    {
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Mug',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $mug = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'MUG-1',
            'values' => [
                'name' => 'Blue mug',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $mug);
        $this->em->clear();

        $this->client->request('GET', '/test-catalog/products/' . $mug->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Blue mug');
        self::assertSelectorNotExists('.hive-catalog-product__available');
        self::assertSelectorNotExists('.hive-catalog-price');
    }
}
