<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use CmsIg\Seal\EngineInterface;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryFiltersInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\CategoryInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateCategoryMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\SetStockMessage;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Search\CatalogFilterSelection;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Application\Search\CatalogQuery;
use Yiggle\Hive\Catalog\Application\Search\CatalogResult;
use Yiggle\Hive\Catalog\Application\Search\CatalogSearchInterface;
use Yiggle\Hive\Catalog\Application\Search\CatalogSort;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Check\CatalogIndexCheck;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Tests\Kernel\CatalogSearchTestKernel;
use Yiggle\Hive\Tests\Support\Catalog\TestCatalogNumber;

/**
 * Three posters in colours and paper weights, indexed on save through SEAL on Loupe.
 */
final class CatalogSearchFunctionalTest extends CatalogFunctionalTestCase
{
    /**
     * @var array<string, string> name => product id
     */
    private array $products = [];

    private Attribute $paper;

    protected function setUp(): void
    {
        new Filesystem()->remove(sys_get_temp_dir() . CatalogSearchTestKernel::INDEX_DIR);
        TestCatalogNumber::$distances = [];
        parent::setUp();
        // Created before any property exists: the schema does not depend on the catalogue's setup.
        $engine = self::getContainer()->get(EngineInterface::class);
        self::assertInstanceOf(EngineInterface::class, $engine);
        $engine->createIndex(CatalogIndexFields::INDEX);
        $colour = $this->property([
            'label' => 'Colour',
            'type' => 'choice',
            'filterable' => true,
            'choices' => [[
                'label' => 'Red',
            ], [
                'label' => 'Blue',
            ]],
        ]);
        $this->paper = $this->property([
            'label' => 'Paper',
            'type' => 'whole_number',
            'filterable' => true,
        ]);
        $description = $this->property([
            'label' => 'Description',
            'type' => 'long_text',
            'translatable' => true,
        ]);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $colour->getId(),
            ], [
                'attribute' => $this->paper->getId(),
            ], [
                'attribute' => $description->getId(),
            ]],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $red = $colour->getChoices()[0]->getId();
        $blue = $colour->getChoices()[1]->getId();
        $this->products['Sunset'] = $this->product($type, 'Sunset', [
            'colour' => $red,
            'paper' => 200,
            'description' => 'A sunset over the sea',
        ]);
        $this->products['Harbour'] = $this->product($type, 'Harbour', [
            'colour' => $blue,
            'paper' => 300,
            'description' => 'Boats in a harbour',
        ]);
        $this->products['Rose'] = $this->product($type, 'Rose', [
            'colour' => $red,
            'paper' => 300,
            'description' => 'A single rose',
        ]);
        $this->dispatch(new ModifyProductMessage($this->products['Harbour'], ProductChange::of([
            'values' => [
                'name' => 'Haven',
                'description' => 'Boten in een haven',
            ],
        ], 'nl')));
    }

    public function testTheSetupCheckTellsWhetherTheIndexHoldsTheProducts(): void
    {
        $engine = self::getContainer()->get(EngineInterface::class);
        $products = self::getContainer()->get(ProductRepositoryInterface::class);
        self::assertInstanceOf(EngineInterface::class, $engine);
        self::assertInstanceOf(ProductRepositoryInterface::class, $products);
        $check = new CatalogIndexCheck($products, $engine);
        self::assertSame(CheckStatus::Ok, $check->check()[0]->status);

        $engine->dropIndex(CatalogIndexFields::INDEX);
        self::assertSame(CheckStatus::Error, $check->check()[0]->status);
        $engine->createIndex(CatalogIndexFields::INDEX);
        self::assertSame(CheckStatus::Warning, $check->check()[0]->status, 'Products but no documents: reindex.');
        self::assertSame(CheckStatus::Skipped, new CatalogIndexCheck($products)->check()[0]->status);
    }

    public function testTheIndexIsMadeWithTheFirstProduct(): void
    {
        $engine = self::getContainer()->get(EngineInterface::class);
        self::assertInstanceOf(EngineInterface::class, $engine);
        $engine->dropIndex(CatalogIndexFields::INDEX);
        self::assertSame([], $this->search(new CatalogQuery('en', 'rose'))->productIds);
        $none = $this->createStub(ProductRepositoryInterface::class);
        self::assertSame(CheckStatus::Ok, new CatalogIndexCheck($none, $engine)->check()[0]->status);

        $this->dispatch(new ModifyProductMessage($this->products['Rose'], ProductChange::of([
            'sku' => 'R1',
        ], 'en')));
        self::assertSame([$this->products['Rose']], $this->search(new CatalogQuery('en', 'rose'))->productIds);
    }

    public function testAProductIsFoundByItsNumberWithoutTheSpacesInIt(): void
    {
        $this->dispatch(new ModifyProductMessage($this->products['Rose'], ProductChange::of([
            'sku' => '04E-115 561 H',
        ], 'en')));

        self::assertSame([$this->products['Rose']], $this->search(new CatalogQuery('en', '04E115561H'))->productIds);
    }

    public function testFilterByAChoiceAndANumberRangeAndSort(): void
    {
        $result = $this->search(new CatalogQuery('en', filters: new CatalogFilterSelection([
            'colour' => ['red'],
        ], [
            'paper' => [
                'min' => 250,
                'max' => null,
            ],
        ], ['colour'])));

        self::assertSame([$this->products['Rose']], $result->productIds);
        self::assertSame(['Rose', 'Sunset'], $this->names($this->search(new CatalogQuery('en', filters: new CatalogFilterSelection([
            'colour' => ['red'],
        ]), sort: new CatalogSort(CatalogSort::NAME)))->productIds));
        self::assertSame('Sunset', $this->names($this->search(new CatalogQuery('en', sort: new CatalogSort('paper', true)))->productIds)[2], 'The lightest paper comes last.');
        self::assertEquals([
            'red' => 2,
            'blue' => 1,
        ], $this->search(new CatalogQuery('en', filters: new CatalogFilterSelection(facets: ['colour'])))->facets['colour'] ?? [], 'Counts per choice, in any order.');
    }

    public function testANumberMadeFilterableLaterFiltersWithoutBuildingTheIndexAgain(): void
    {
        $heavy = new CatalogQuery('en', filters: new CatalogFilterSelection(ranges: [
            'paper' => [
                'min' => 250,
                'max' => null,
            ],
        ]));
        $this->dispatch($this->modifyAttribute($this->paper->getId(), [
            'label' => 'Paper',
            'type' => 'whole_number',
            'filterable' => false,
        ]));
        self::assertCount(3, $this->search($heavy)->productIds, 'A number that no longer filters is not filtered on.');

        $this->dispatch($this->modifyAttribute($this->paper->getId(), [
            'label' => 'Paper',
            'type' => 'whole_number',
            'filterable' => true,
        ]));
        self::assertSame(['Harbour', 'Rose'], $this->names($this->search($heavy)->productIds));
    }

    public function testVisitorsFilterAndSortOnANumberOfAnotherSlice(): void
    {
        $names = fn (): array => $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text()));
        $this->client->request('GET', '/_hive/catalog/search?q=');
        self::assertSelectorNotExists('input[name="range[test_distance][min]"]', 'No product has one yet.');

        TestCatalogNumber::$distances = [
            $this->products['Sunset'] => 125,
            $this->products['Harbour'] => 40,
            $this->products['Rose'] => 301,
        ];
        $this->dispatch(new ProductsChanged(array_values($this->products)));

        $this->client->request('GET', '/_hive/catalog/search?q=&sort=-test_distance');
        self::assertSame(['Rose', 'Sunset', 'Harbour'], $names());
        self::assertSelectorExists('select[name="sort"] option[value="-test_distance"][selected]');
        self::assertSelectorExists('input[name="range[test_distance][min]"][placeholder="4"][step="0.1"]');
        self::assertSelectorExists('input[name="range[test_distance][max]"][placeholder="31"]', 'Whole units around what is found, so a slider reaches both ends.');

        $this->client->request('GET', '/_hive/catalog/search?q=&sort=test_distance&range[test_distance][min]=12.5');
        self::assertSame(['Sunset', 'Rose'], $names());
        self::assertSelectorExists('input[name="range[test_distance][min]"][value="12.5"]');
    }

    public function testVisitorsFilterOnAChoiceInDigits(): void
    {
        $size = $this->property([
            'label' => 'Shoe size',
            'type' => 'choice',
            'filterable' => true,
            'choices' => [[
                'label' => '38',
            ], [
                'label' => '40',
            ]],
        ]);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Shoe',
            'attributes' => [[
                'attribute' => $size->getId(),
            ]],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        foreach ($size->getChoices() as $choice) {
            $this->product($type, 'Boot ' . $choice->getCode(), [
                'shoe_size' => $choice->getId(),
            ]);
        }

        $this->client->request('GET', '/_hive/en/catalog/search?filter[shoe_size][]=38');
        self::assertSame(['Boot 38'], $this->client->getCrawler()->filter('.hive-catalog-card__name')->each(static fn ($name): string => $name->text()));
        self::assertSelectorExists('input[name="filter[shoe_size][]"][value="38"][checked]');
        self::assertSelectorExists('input[name="filter[shoe_size][]"][value="40"]:not([checked])');
    }

    public function testVisitorsFilterOnTextAndOnYesOrNo(): void
    {
        $brand = $this->property([
            'label' => 'Brand',
            'type' => 'text',
        ]);
        $framed = $this->property([
            'label' => 'Framed',
            'type' => 'yes_no',
        ]);
        $note = $this->property([
            'label' => 'Supplier',
            'type' => 'text',
            'shownToVisitors' => false,
        ]);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Print',
            'attributes' => array_map(static fn (Attribute $attribute): array => [
                'attribute' => $attribute->getId(),
            ], [$brand, $framed, $note]),
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        foreach ([
            'Tulip' => ['Zebra: prints', true],
            'Lily' => ['acme', false],
            'Iris' => ['acme', true],
        ] as $name => [$of, $has]) {
            $this->products[$name] = $this->product($type, $name, [
                'brand' => $of,
                'framed' => $has,
                'supplier' => 'Warehouse 12',
            ]);
        }
        foreach ([$brand, $framed] as $attribute) {
            $this->dispatch($this->modifyAttribute($attribute->getId(), [
                'filterable' => true,
            ]));
        }

        $page = $this->client->request('GET', '/_hive/en/catalog/search?q=');
        $labels = static fn (string $code): array => $page->filter('input[name="filter[' . $code . '][]"]')->each(static fn ($input): string => trim($input->closest('label')?->text() ?? ''));
        self::assertSame(['acme (2)', 'Zebra: prints (1)'], $labels('brand'), 'Turning a filter on is enough: the products are indexed again.');
        self::assertSame(['Yes (2)', 'No (1)'], $labels('framed'));

        $this->client->request('GET', '/_hive/en/catalog/search?filter[brand][]=acme&filter[framed][]=1');
        self::assertSame(['Iris'], $this->client->getCrawler()->filter('.hive-catalog-card__name')->each(static fn ($name): string => $name->text()));
        $this->client->request('GET', '/_hive/en/catalog/search?filter[brand][]=Zebra: prints');
        self::assertSelectorCount(1, '.hive-catalog-card');

        $this->client->request('GET', '/test-catalog/products/' . $this->products['Lily']);
        self::assertSelectorTextContains('.hive-catalog-product__values', 'Framed No');
        self::assertStringNotContainsString('Warehouse', (string) $this->client->getResponse()->getContent(), 'What is only for editors stays with them.');
        self::assertSame(3, $this->search(new CatalogQuery('en', 'warehouse'))->total);
    }

    public function testACategoryCanOfferANumberOfAnotherSlice(): void
    {
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
        ]), 'en', filters: new CategoryFiltersInput(['test_distance'])));

        self::assertInstanceOf(Category::class, $category);
        self::assertSame(['test_distance'], $category->getFilters());
    }

    public function testWhatIsSoldOutIsMarkedAndCanBeLeftOut(): void
    {
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
            'products' => array_values($this->products),
        ]), 'en'));
        self::assertInstanceOf(Category::class, $category);
        $this->client->request('GET', '/test-catalog/categories/' . $category->getId());
        self::assertSelectorNotExists('input[name="available"]', 'Without counted stock there is nothing to leave out.');

        $this->dispatch(new SetStockMessage($this->products['Sunset'], 0));
        $this->dispatch(new SetStockMessage($this->products['Rose'], 4));

        self::assertSame(['Harbour', 'Rose'], $this->names($this->search(new CatalogQuery('en', filters: new CatalogFilterSelection(availableOnly: true), sort: new CatalogSort(CatalogSort::NAME)))->productIds));
        $this->client->request('GET', '/test-catalog/categories/' . $category->getId() . '?available=1');
        self::assertSelectorExists('input[name="available"][checked]');
        self::assertSame(['Harbour', 'Rose'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
        $views = self::getContainer()->get(ProductViewProviderInterface::class);
        self::assertInstanceOf(ProductViewProviderInterface::class, $views);
        self::assertSame([false, true], [$views->product($this->products['Sunset'], 'en')?->isAvailable(), $views->product($this->products['Rose'], 'en')?->isAvailable()]);
        $this->client->request('GET', '/test-catalog/products/' . $this->products['Sunset']);
        self::assertSelectorTextContains('.hive-catalog-product__sold-out', 'Sold out');
        $this->client->request('GET', '/test-catalog/products/' . $this->products['Rose']);
        self::assertSelectorNotExists('.hive-catalog-product__sold-out', 'The count itself is never printed.');
    }

    public function testACategoryOnlyOffersFiltersItsProductsHave(): void
    {
        $size = $this->property([
            'label' => 'Size',
            'type' => 'choice',
            'filterable' => true,
            'choices' => [[
                'label' => 'S',
            ]],
        ]);
        $width = $this->property([
            'label' => 'Width',
            'type' => 'whole_number',
            'filterable' => true,
        ]);
        $shirt = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Shirt',
            'attributes' => [[
                'attribute' => $size->getId(),
            ], [
                'attribute' => $width->getId(),
            ]],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $shirt);
        $this->product($shirt, 'Tee', [
            'size' => $size->getChoices()[0]->getId(),
            'width' => 50,
        ]);
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
            'products' => array_values($this->products),
        ]), 'en'));
        self::assertInstanceOf(Category::class, $category);

        $this->client->request('GET', '/test-catalog/categories/' . $category->getId());

        self::assertSelectorExists('input[name="filter[colour][]"]');
        self::assertSelectorExists('input[name="range[paper][min]"]');
        self::assertSelectorNotExists('input[name="filter[size][]"]', 'No poster has a size.');
        self::assertSelectorNotExists('input[name="range[width][min]"]', 'No poster type holds a width.');
    }

    public function testAChoiceThatWouldFindNothingIsLeftOutAlsoAfterTickingAnother(): void
    {
        $this->client->request('GET', '/_hive/catalog/search?q=rose&filter[colour][]=red');

        self::assertSelectorExists('input[name="filter[colour][]"][value="red"][checked]');
        self::assertSelectorNotExists('input[name="filter[colour][]"][value="blue"]', 'No rose is blue, so blue finds nothing.');
    }

    public function testTickingAColourKeepsTheOtherColoursAtTheirOwnCounts(): void
    {
        $this->client->request('GET', '/_hive/catalog/search?q=&filter[colour][]=red');

        $colours = $this->client->getCrawler()->filter('input[name="filter[colour][]"]')->each(static fn ($input): string => trim($input->ancestors()->first()->text()));
        self::assertSame(['Red (2)', 'Blue (1)'], $colours, 'Ticking Blue as well would add one product.');
        self::assertSame(['Rose', 'Sunset'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
    }

    public function testANumberRangeShowsTheLowestAndHighestValueOfWhatIsFound(): void
    {
        $this->client->request('GET', '/_hive/catalog/search?q=');
        self::assertSelectorExists('input[name="range[paper][min]"][placeholder="200"]');
        self::assertSelectorExists('input[name="range[paper][max]"][placeholder="300"]');

        $this->client->request('GET', '/_hive/catalog/search?q=&filter[colour][]=blue');
        self::assertSelectorExists('input[name="range[paper][min]"][placeholder="300"]', 'Only the blue poster is found.');

        $this->client->request('GET', '/_hive/catalog/search?q=&range[paper][min]=250');
        self::assertSelectorExists('input[name="range[paper][min]"][placeholder="200"]', 'A number keeps its ends while the visitor narrows it.');
    }

    public function testANumberTheEditorShowsAsASliderGetsOneOverItsBoxes(): void
    {
        $this->client->request('GET', '/_hive/catalog/search?q=');
        self::assertSelectorNotExists('fieldset[data-controller="yiggle--hive-bundle--catalog-range"]', 'Boxes by default.');

        $this->dispatch($this->modifyAttribute($this->paper->getId(), [
            'filterDisplay' => 'slider',
        ]));
        $this->client->request('GET', '/_hive/catalog/search?q=');

        self::assertSelectorExists('fieldset[data-controller="yiggle--hive-bundle--catalog-range"][data-yiggle--hive-bundle--catalog-range-lowest-value="200"][data-yiggle--hive-bundle--catalog-range-highest-value="300"]');
        self::assertSelectorExists('input[name="range[paper][min]"][data-yiggle--hive-bundle--catalog-range-target="min"]', 'The boxes stay the fields.');
    }

    public function testAnUnknownWayToFilterIsRefused(): void
    {
        $this->expectException(CatalogRuleViolation::class);
        $this->dispatch($this->modifyAttribute($this->paper->getId(), [
            'filterDisplay' => 'wheel',
        ]));
    }

    public function testACategoryOffersOnlyTheFiltersItsEditorChose(): void
    {
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
            'products' => array_values($this->products),
        ]), 'en', filters: new CategoryFiltersInput(['colour'])));
        self::assertInstanceOf(Category::class, $category);
        self::assertSame(['colour'], $category->getFilters());

        $this->client->request('GET', '/test-catalog/categories/' . $category->getId() . '?range[paper][min]=250');

        self::assertSelectorExists('input[name="filter[colour][]"]');
        self::assertSelectorNotExists('input[name="range[paper][min]"]', 'Paper is not offered here.');
        self::assertSame(['Harbour', 'Rose', 'Sunset'], $this->sortedNames(), 'A bound the page does not offer narrows nothing.');

        $this->expectException(CatalogRuleViolation::class);
        $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Odd',
        ]), 'en', filters: new CategoryFiltersInput(['name'])));
    }

    public function testATranslatedTextIsFoundInItsLanguageOnly(): void
    {
        self::assertSame([$this->products['Harbour']], $this->search(new CatalogQuery('nl', text: 'boten'))->productIds);
        self::assertSame([], $this->search(new CatalogQuery('en', text: 'boten'))->productIds);
    }

    public function testACategoryPageFiltersAndASearchPageFinds(): void
    {
        $category = $this->dispatch(new CreateCategoryMessage($this->input(CategoryInput::class, [
            'name' => 'Prints',
            'products' => array_values($this->products),
        ]), 'en'));
        self::assertInstanceOf(Category::class, $category);

        $this->client->request('GET', '/test-catalog/categories/' . $category->getId() . '?filter[colour][]=blue');
        self::assertResponseIsSuccessful();
        self::assertSame(['Harbour'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
        self::assertSelectorExists('input[name="filter[colour][]"][value="blue"][checked]');
        self::assertSelectorExists('input[name="range[paper][min]"]');

        $this->client->request('GET', '/_hive/catalog/search?q=rose');
        self::assertResponseIsSuccessful();
        self::assertSame(['Rose'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
        // The list follows the search field and the filters: they submit into its frame, and a product opens as a page.
        self::assertSelectorExists('main[data-controller="yiggle--hive-bundle--catalog-search"] turbo-frame#hive-catalog-listing form.hive-catalog-filters');
        self::assertSelectorExists('form.hive-catalog-search__form[data-turbo-frame="hive-catalog-listing"]');
        self::assertSelectorNotExists('turbo-frame#hive-catalog-listing a.hive-catalog-card:not([data-turbo-frame="_top"])');
        self::assertSelectorExists('[aria-live="polite"][data-yiggle--hive-bundle--catalog-search-target="status"]');
    }

    private function search(CatalogQuery $query): CatalogResult
    {
        $search = self::getContainer()->get(CatalogSearchInterface::class);
        self::assertInstanceOf(CatalogSearchInterface::class, $search);
        self::assertTrue($search->available());

        return $search->search($query);
    }

    /**
     * @param list<string> $ids
     *
     * @return list<string>
     */
    private function names(array $ids): array
    {
        $names = array_flip($this->products);

        return array_map(static fn (string $id): string => $names[$id] ?? $id, $ids);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function product(ProductType $type, string $name, array $values): string
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => strtoupper($name),
            'values' => [
                'name' => $name,
            ] + $values,
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function property(array $data): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute($data, 'en'));
        self::assertInstanceOf(Attribute::class, $attribute);

        return $attribute;
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return CatalogSearchTestKernel::class;
    }

    /**
     * @return list<string>
     */
    private function sortedNames(): array
    {
        $names = $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text()));
        sort($names);

        return $names;
    }
}
