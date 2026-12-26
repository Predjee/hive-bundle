<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Stock\StockUse;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\FormFields;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductFormMetadataLoader;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\UncountedStockVisitor;
use Yiggle\Hive\Tests\Kernel\ShopElsewhereTestKernel;
use Yiggle\Hive\Tests\Support\Bridge\OutsideShop;
use Yiggle\Hive\Tests\Support\Bridge\OutsideStock;

/**
 * A mug of the catalogue that another shop sells.
 */
final class ShopElsewhereFunctionalTest extends CatalogFunctionalTestCase
{
    private Product $mug;

    private Category $kitchen;

    protected function setUp(): void
    {
        parent::setUp();
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Mug',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $kitchen = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Kitchen',
        ]), 'en'));
        self::assertInstanceOf(Category::class, $kitchen);
        $this->kitchen = $kitchen;
        $mug = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'MUG-1',
            'values' => [
                'name' => 'Blue mug',
            ],
            'categories' => [$kitchen->getId()],
        ], 'en')));
        self::assertInstanceOf(Product::class, $mug);
        $this->mug = $mug;
        $this->em->clear();
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopElsewhereTestKernel::class;
    }

    public function testItsPriceAndButtonAreOnTheCataloguesPages(): void
    {
        $this->sells(1250, 3);

        $page = $this->client->request('GET', '/test-catalog/products/' . $this->mug->getId());
        self::assertResponseIsSuccessful();
        self::assertSame('€12.50', $page->filter('.hive-catalog-price')->text());
        self::assertSame('https://shop.example.test/mug-1', $page->filter('.hive-catalog-order__button')->attr('href'));
        self::assertStringContainsString('"price":"12.50","priceCurrency":"EUR"', (string) $this->client->getResponse()->getContent());

        $list = $this->client->request('GET', '/test-catalog/categories/' . $this->kitchen->getId());
        self::assertSame('€12.50', $list->filter('.hive-catalog-price')->text());
    }

    public function testWhatIsSoldOutThereIsSoldOutHere(): void
    {
        $this->sells(1250, 0);

        $this->client->request('GET', '/test-catalog/products/' . $this->mug->getId());

        self::assertSelectorTextContains('main, body', 'Sold out');
    }

    public function testEditorsFillInNoStock(): void
    {
        $options = [
            'id' => $this->mug->getId(),
        ];
        $loader = self::getContainer()->get(ProductFormMetadataLoader::class);
        self::assertInstanceOf(ProductFormMetadataLoader::class, $loader);
        $form = $loader->getMetadata(CatalogAdminKeys::FORM_PRODUCT, 'en', $options);
        self::assertNotNull($form);
        new UncountedStockVisitor(new StockUse(false))->visitFormMetadata($form, 'en', $options);

        $hidden = [];
        foreach (FormFields::in($form->getItems()) as $field) {
            $hidden[$field->getName()] = $field->getVisibleCondition() === 'false';
        }
        self::assertSame(['stock'], array_keys(array_filter($hidden)));
    }

    public function testAShopThatDoesNotAnswerLeavesThePageAsItIs(): void
    {
        $this->sells(1250, 3);
        $this->shop()->down = true;
        $this->outsideStock()->down = true;

        $this->client->request('GET', '/test-catalog/products/' . $this->mug->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.hive-catalog-price');
        $this->expectLoggedErrors('/A connected (stock|shop)/', '/A connected (stock|shop)/');
    }

    private function sells(int $cents, int $left): void
    {
        $this->shop()->prices['MUG-1'] = $cents;
        $this->outsideStock()->units['MUG-1'] = $left;
    }

    private function shop(): OutsideShop
    {
        $shop = self::getContainer()->get(OutsideShop::class);

        return $shop instanceof OutsideShop ? $shop : self::fail('No shop.');
    }

    private function outsideStock(): OutsideStock
    {
        $stock = self::getContainer()->get(OutsideStock::class);

        return $stock instanceof OutsideStock ? $stock : self::fail('No stock.');
    }
}
