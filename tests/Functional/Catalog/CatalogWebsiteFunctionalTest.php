<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Website\CategoryPages;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductSmartContentProvider;
use Yiggle\Hive\Tests\Support\Shared\QueryCounter;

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
        $description = $this->dispatch($this->createAttribute([
            'label' => 'Description',
            'type' => 'text',
            'translatable' => true,
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $description);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $description->getId(),
                'required' => true,
            ]],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
        $prints = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
        ]), 'en'));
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
        self::assertSelectorTextContains('.hive-catalog-product__values dt', 'Description');
        self::assertSelectorTextContains('.hive-catalog-product__values dd', 'A sunset over the sea');

        $this->client->request('GET', '/test-catalog/products/' . $incomplete);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        $this->expectLoggedErrors('/NotFoundHttpException/');
    }

    public function testTheTextUsedAsDescriptionIsShownAsTextAndNotAsADetail(): void
    {
        $story = $this->dispatch($this->createAttribute([
            'label' => 'Story',
            'type' => 'rich_text',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $story);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Book',
            'attributes' => [[
                'attribute' => $story->getId(),
            ]],
        ]), 'en', ProductTypeRolesInput::with(AttributeRole::Description, $story->getId())));
        self::assertInstanceOf(ProductType::class, $type);
        $book = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'BK-1',
            'values' => [
                'name' => 'Atlas',
                'story' => '<p>Maps of <strong>every</strong> sea.</p><script>alert(1)</script>',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $book);

        $this->client->request('GET', '/test-catalog/products/' . $book->getId());

        self::assertSelectorTextContains('.hive-catalog-product__description strong', 'every');
        self::assertSelectorNotExists('.hive-catalog-product__description script');
        self::assertSelectorNotExists('.hive-catalog-product__values');
        self::assertSelectorTextContains('.hive-catalog-product__sku', 'Article number BK-1');
    }

    public function testALongTextAsDescriptionKeepsItsLinesAndStaysText(): void
    {
        $note = $this->dispatch($this->createAttribute([
            'label' => 'Note',
            'type' => 'long_text',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $note);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Card',
            'attributes' => [[
                'attribute' => $note->getId(),
            ]],
        ]), 'en', ProductTypeRolesInput::with(AttributeRole::Description, $note->getId())));
        self::assertInstanceOf(ProductType::class, $type);
        $card = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'CA-1',
            'values' => [
                'name' => 'Card',
                'note' => "Folded.\n<b>Blank</b> inside.",
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $card);

        $this->client->request('GET', '/test-catalog/products/' . $card->getId());

        self::assertSelectorExists('.hive-catalog-product__description p br');
        self::assertSelectorNotExists('.hive-catalog-product__description b');
        self::assertSelectorTextContains('.hive-catalog-product__description', '<b>Blank</b> inside.');
    }

    public function testTheSearchEngineTitleAndDescriptionAreTheProductsOwnOrItsNameAndDescription(): void
    {
        $product = $this->product('Sunset', 'A sunset over the sea');

        $this->client->request('GET', '/test-catalog/products/' . $product);
        self::assertSelectorTextSame('title', 'Sunset');
        self::assertSame('A sunset over the sea', $this->client->getCrawler()->filter('meta[name="description"]')->attr('content'));

        $this->dispatch(new ModifyProductMessage($product, ProductChange::of([
            'seoTitle' => 'Sunset poster – buy online',
            'seoDescription' => '  A poster   of a sunset. ',
        ], 'en')));
        $this->client->request('GET', '/test-catalog/products/' . $product);

        self::assertSelectorTextSame('title', 'Sunset poster – buy online');
        self::assertSame('A poster of a sunset.', $this->client->getCrawler()->filter('meta[name="description"]')->attr('content'));
    }

    public function testTheHeadTellsSearchEnginesAndSocialNetworksAboutTheProductSafely(): void
    {
        $product = $this->product('Sunset </script><script>alert(1)</script>', 'A sunset over the sea');
        $this->dispatch(new ModifyProductMessage($product, ProductChange::of([
            'seoNoIndex' => true,
        ], 'en')));

        $this->client->request('GET', '/test-catalog/products/' . $product);
        $html = (string) $this->client->getResponse()->getContent();

        self::assertSelectorExists('meta[name="robots"][content="noindex"]');
        self::assertSame('product', $this->client->getCrawler()->filter('meta[property="og:type"]')->attr('content'));
        self::assertStringContainsString('"@type":"Product"', $html);
        self::assertStringContainsString('"availability":"https://schema.org/InStock"', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html, 'A name cannot close the data script.');
        self::assertCount(1, $this->client->getCrawler()->filter('script[type="application/ld+json"]'));
    }

    public function testACategoryPageListsItsShownProductsInOrder(): void
    {
        $this->product('Sunset', 'A sunset');
        $this->product('Dawn', null);
        $this->product('Harbour', 'A harbour');

        $this->client->request('GET', '/test-catalog/categories/' . $this->prints->getId());

        self::assertResponseIsSuccessful();
        self::assertSame(['Sunset', 'Harbour'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
        self::assertSelectorExists('.hive-shell[data-hive-brand="site"] .hive-catalog-card', 'In the house style, a card per product.');
        self::assertSelectorTextContains('.hive-catalog-listing__count', '2 products');
        self::assertSelectorNotExists('meta[name="robots"]', 'A category page is for search engines.');
    }

    public function testACategoryLinksUpToItsParentAndNamesItsSubcategories(): void
    {
        $posters = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Posters',
        ]), 'en', $this->prints->getId()));
        self::assertInstanceOf(Category::class, $posters);

        $this->client->request('GET', '/test-catalog/categories/' . $this->prints->getId());
        self::assertSelectorNotExists('.hive-catalog-back');
        self::assertSelectorTextContains('.hive-catalog-category__subcategories-label', 'Subcategories');
        self::assertSelectorTextContains('.hive-catalog-category__children', 'Posters');

        $pages = self::getContainer()->get(CategoryPages::class);
        self::assertInstanceOf(CategoryPages::class, $pages);
        $page = $pages->page($posters->getId(), 'en');
        self::assertSame([
            'id' => $this->prints->getId(),
            'name' => 'Prints',
        ], $page?->place->parent, 'The page links up to it where it has an address.');
        self::assertSame([], $page->place->children);
    }

    public function testALongListAsksTheDatabaseNoMoreThanAShortOne(): void
    {
        $this->product('Sunset', 'A sunset');
        $short = $this->queriesOfTheCategory();
        foreach (['Dawn', 'Noon', 'Dusk', 'Night'] as $name) {
            $this->product($name, 'A ' . $name);
        }

        self::assertSame($short, $this->queriesOfTheCategory());
    }

    private function queriesOfTheCategory(): int
    {
        $this->em->clear();
        QueryCounter::reset();
        $this->client->request('GET', '/test-catalog/categories/' . $this->prints->getId());
        self::assertResponseIsSuccessful();

        return QueryCounter::count();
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
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'sku' => strtoupper($name),
            'categories' => [$this->prints->getId()],
            'values' => array_filter([
                'name' => $name,
                'description' => $description,
            ]),
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }
}
