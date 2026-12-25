<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategorySeoInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductRestore;
use Yiggle\Hive\Catalog\Application\Product\ProductSideRecords;
use Yiggle\Hive\Catalog\Application\Product\ProductSnapshots;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * Search engine texts belong to the product and the category, per language, on their own page.
 */
final class SearchEngineTextsFunctionalTest extends CatalogFunctionalTestCase
{
    private string $productId;

    protected function setUp(): void
    {
        parent::setUp();
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'SUNSET',
            'values' => [
                'name' => 'Sunset',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->productId = $product->getId();
    }

    public function testTheProductPageSavesItsTextsPerLanguageAndAnEmptiedOneIsGone(): void
    {
        $this->save('en', [
            'seoTitle' => 'Sunset poster',
            'seoSlug' => 'Sunset Poster!',
            'seoNoIndex' => true,
        ]);
        $this->save('nl', [
            'seoTitle' => 'Zonsondergang',
        ]);

        self::assertSame(['Sunset poster', 'sunset-poster', true, false], $this->texts('en'));
        self::assertSame(['Zonsondergang', null, false, false], $this->texts('nl'));

        $this->save('en', [
            'seoSlug' => 'sunset-poster',
        ]);
        self::assertSame([null, 'sunset-poster', false, false], $this->texts('en'), 'Sulu leaves an emptied field out.');

        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $this->productId . '?locale=en', [
            'seoTitle' => str_repeat('x', 256),
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheTrashKeepsTheTexts(): void
    {
        $this->save('en', [
            'seoTitle' => 'Sunset poster',
        ]);
        $product = $this->em->find(Product::class, $this->productId);
        self::assertInstanceOf(Product::class, $product);
        $snapshots = self::getContainer()->get(ProductSnapshots::class);
        $sides = self::getContainer()->get(ProductSideRecords::class);
        self::assertInstanceOf(ProductSnapshots::class, $snapshots);
        self::assertInstanceOf(ProductSideRecords::class, $sides);
        $snapshot = json_decode((string) json_encode([...$snapshots->take($product), ...$sides->take($product)]), true);
        self::assertIsArray($snapshot);
        $this->dispatch(new RemoveProductMessage($this->productId));
        $this->em->getConnection()->executeStatement('DELETE FROM hive_catalog_product_seo WHERE product_id = ?', [$this->productId]);
        $this->em->clear();

        $restore = self::getContainer()->get(ProductRestore::class);
        self::assertInstanceOf(ProductRestore::class, $restore);
        $restore->restore($snapshot);
        $this->em->flush();
        $this->em->clear();

        self::assertSame('Sunset poster', $this->texts('en')[0]);
    }

    public function testACategoryKeepsItsTextsPerLanguage(): void
    {
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
        ]), 'en', seo: new CategorySeoInput(seoTitle: 'Art prints', seoHideInSitemap: true)));
        self::assertInstanceOf(Category::class, $category);
        $this->dispatch(new ModifyCategoryMessage($category->getId(), $this->input(CategoryInput::class, [
            'name' => 'Prints',
        ]), 'en', seo: new CategorySeoInput(seoDescription: 'Posters and prints')));

        $this->client->request('GET', '/admin/api/hive/catalog/categories/' . $category->getId() . '?locale=en');
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        self::assertSame([null, 'Posters and prints', false, false], [$data['seoTitle'], $data['seoDescription'], $data['seoNoIndex'], $data['seoHideInSitemap']], 'The page sends every field, so one left out is empty.');
    }

    /**
     * @param array<string, mixed> $form
     */
    private function save(string $locale, array $form): void
    {
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $this->productId . '?locale=' . $locale, $form);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $this->em->clear();
    }

    /**
     * @return array{mixed, mixed, mixed, mixed}
     */
    private function texts(string $locale): array
    {
        $this->client->request('GET', '/admin/api/hive/catalog/products/' . $this->productId . '?locale=' . $locale);
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return [$data['seoTitle'], $data['seoSlug'], $data['seoNoIndex'], $data['seoHideInSitemap']];
    }
}
