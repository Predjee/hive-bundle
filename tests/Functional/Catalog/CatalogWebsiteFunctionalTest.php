<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductSmartContentProvider;

/**
 * Posters in a category Prints; one of them has no description and is not shown.
 */
final class CatalogWebsiteFunctionalTest extends CatalogFunctionalTestCase
{
    private ProductType $type;

    private Category $prints;

    protected function setUp(): void
    {
        parent::setUp();
        $description = $this->dispatch(new CreateAttributeMessage([
            'label' => 'Description',
            'type' => 'text',
            'translatable' => true,
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $description);
        $type = $this->dispatch(new CreateProductTypeMessage([
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $description->getId(),
                'required' => true,
            ]],
        ], 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
        $prints = $this->dispatch(new CreateCategoryMessage([
            'name' => 'Prints',
        ], 'en'));
        self::assertInstanceOf(Category::class, $prints);
        $this->prints = $prints;
    }

    public function testAProductPageShowsAShownProductAndNotAnIncompleteOne(): void
    {
        $shown = $this->product('Sunset', 'A sunset over the sea');
        $incomplete = $this->product('Dawn', null);

        $this->client->request('GET', '/test-catalog/products/' . $shown);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Sunset');
        self::assertSelectorTextContains('.hive-catalog-product__values', 'A sunset over the sea');

        $this->client->request('GET', '/test-catalog/products/' . $incomplete);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->expectLoggedErrors('/NotFoundHttpException/');
    }

    public function testACategoryPageListsItsShownProductsInOrder(): void
    {
        $this->product('Sunset', 'A sunset');
        $this->product('Dawn', null);
        $this->product('Harbour', 'A harbour');

        $this->client->request('GET', '/test-catalog/categories/' . $this->prints->getId());

        self::assertResponseIsSuccessful();
        self::assertSame(['Sunset', 'Harbour'], $this->client->getCrawler()->filter('.hive-catalog-category__products li')->each(static fn ($item): string => trim($item->text())));
    }

    public function testSmartContentFindsShownProductsOfACategory(): void
    {
        $this->product('Sunset', 'A sunset');
        $this->product('Dawn', null);
        $types = self::getContainer()->get(ProductTypeRepositoryInterface::class);
        $query = self::getContainer()->get(ShownProductsQueryInterface::class);
        self::assertInstanceOf(ProductTypeRepositoryInterface::class, $types);
        self::assertInstanceOf(ShownProductsQueryInterface::class, $query);
        $provider = new ProductSmartContentProvider($query, $types);
        $filters = [
            'categories' => [],
            'categoryOperator' => 'OR',
            'websiteCategories' => [],
            'websiteCategoryOperator' => 'OR',
            'tags' => [],
            'tagOperator' => 'OR',
            'websiteTags' => [],
            'websiteTagOperator' => 'OR',
            'typesOperator' => 'OR',
            'excludeDuplicates' => false,
            'locale' => 'en',
            'dataSource' => $this->prints->getId(),
            'includeSubFolders' => true,
            'types' => [$this->type->getId()],
            'limit' => 10,
            'offset' => 0,
        ];

        self::assertSame(['Sunset'], array_column($provider->findFlatBy($filters, []), 'title'));
        self::assertSame(1, $provider->countBy($filters));
    }

    private function product(string $name, ?string $description): string
    {
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), [
            'sku' => strtoupper($name),
            'categories' => [$this->prints->getId()],
            'values' => array_filter([
                'name' => $name,
                'description' => $description,
            ]),
        ], 'en'));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }
}
