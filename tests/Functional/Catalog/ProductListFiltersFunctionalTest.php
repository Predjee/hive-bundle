<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata\ProductsList;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminListBuilder;

/**
 * Posters in colours and papers, and a mug, in a category tree Wall art › Posters.
 */
final class ProductListFiltersFunctionalTest extends CatalogFunctionalTestCase
{
    /**
     * @var array<string, string> choice code => id
     */
    private array $choices = [];

    /**
     * @var array<string, string> sku => product id
     */
    private array $products = [];

    private ProductType $poster;

    protected function setUp(): void
    {
        parent::setUp();
        $colour = $this->property('Colour', ['Red', 'Blue']);
        $paper = $this->property('Paper', ['Matte', 'Glossy']);
        $poster = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $colour->getId(),
            ], [
                'attribute' => $paper->getId(),
            ]],
        ]), 'en'));
        $mug = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Mug',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $poster);
        self::assertInstanceOf(ProductType::class, $mug);
        $this->poster = $poster;
        $this->product($poster, 'RED-MATTE', [
            'colour' => 'red',
            'paper' => 'matte',
        ]);
        $this->product($poster, 'RED-GLOSSY', [
            'colour' => 'red',
            'paper' => 'glossy',
        ]);
        $this->product($poster, 'BLUE-MATTE', [
            'colour' => 'blue',
            'paper' => 'matte',
        ]);
        $this->product($mug, 'MUG', [], enabled: false);
    }

    public function testFiltersOnProductTypeAndActive(): void
    {
        self::assertSame(['BLUE-MATTE', 'RED-GLOSSY', 'RED-MATTE'], $this->skus([
            'productType' => $this->poster->getId(),
        ]));
        self::assertSame(['MUG'], $this->skus([
            'enabled' => 'no',
        ]));
        self::assertSame(['BLUE-MATTE', 'MUG', 'RED-GLOSSY', 'RED-MATTE'], $this->skus([
            'enabled' => 'yes,no',
        ]), 'Both answers is no filter.');
    }

    public function testChoicesOfOnePropertyAreEitherAndPropertiesAreBoth(): void
    {
        self::assertSame(['BLUE-MATTE', 'RED-GLOSSY', 'RED-MATTE'], $this->skus([
            'property_colour' => $this->choices['red'] . ',' . $this->choices['blue'],
        ]));
        self::assertSame(['RED-MATTE'], $this->skus([
            'property_colour' => $this->choices['red'],
            'property_paper' => $this->choices['matte'],
        ]));
    }

    public function testACategoryFindsTheProductsBelowIt(): void
    {
        $wallArt = $this->category([
            'name' => 'Wall art',
        ]);
        $posters = $this->category([
            'name' => 'Posters',
        ], $wallArt);
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $this->products['RED-MATTE'] . '?locale=en', [
            'categories' => [$posters],
        ]);
        self::assertResponseIsSuccessful();

        self::assertSame(['RED-MATTE'], $this->skus([
            'category' => $wallArt,
        ]));
    }

    public function testTheWorkspaceListsOneViewAndCountsEveryViewWithinTheFilter(): void
    {
        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en&chip=disabled');
        self::assertResponseIsSuccessful();
        $data = $this->json();
        self::assertSame(['MUG'], array_column($data['_embedded']['hive_catalog_products'], 'sku'));
        self::assertSame(
            [
                'all' => 4,
                'enabled' => 3,
                'disabled' => 1,
                'draft' => 0,
                'incomplete' => 0,
                'low' => 0,
                'sold_out' => 0,
            ],
            array_column($data['counts'], 'count', 'key'),
        );
        self::assertSame('Switched off', array_column($data['counts'], 'label', 'key')['disabled']);

        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en&' . http_build_query([
            'filter' => [
                'productType' => [$this->poster->getId()],
            ],
        ]));
        self::assertSame(3, array_column($this->json()['counts'], 'count', 'key')['all']);

        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=nl');
        self::assertSame('All', array_column($this->json()['counts'], 'label', 'key')['all'], 'The views are named in the admin\'s language, not the content\'s.');
    }

    public function testTheWorkspaceFilterOffersTypesCategoriesAndPropertiesWithChoices(): void
    {
        $posters = $this->category([
            'name' => 'Posters',
        ], $this->category([
            'name' => 'Wall art',
        ]));
        $this->client->request('GET', '/admin/api/hive/catalog/product-filters?locale=en');
        self::assertResponseIsSuccessful();
        $groups = array_column($this->json(), null, 'key');

        self::assertSame(['productType', 'category', 'property_colour', 'property_paper'], array_keys($groups));
        self::assertContains([
            'value' => $this->poster->getId(),
            'label' => 'Poster',
        ], $groups['productType']['options']);
        self::assertContains([
            'value' => $posters,
            'label' => 'Wall art › Posters',
        ], $groups['category']['options']);
        self::assertSame(['Red', 'Blue'], array_column($groups['property_colour']['options'], 'label'));
    }

    public function testTheListOffersTheCatalogueAsFilters(): void
    {
        $posters = $this->category([
            'name' => 'Posters',
        ], $this->category([
            'name' => 'Wall art',
        ]));
        $list = self::getContainer()->get(ProductsList::class);
        self::assertInstanceOf(ProductsList::class, $list);
        $builder = new AdminListBuilder('en');
        $list->build($builder);
        $options = [];
        foreach ($builder->columns() as $column) {
            $options[$column->name()] = $column->selectOptions();
        }

        self::assertSame('Poster', $options['productType'][$this->poster->getId()] ?? null);
        self::assertSame(['Red', 'Blue'], array_values($options['property_colour'] ?? []));
        self::assertSame('Wall art › Posters', $options['category'][$posters] ?? null);
    }

    /**
     * @param array<string, string> $filter
     *
     * @return list<string>
     */
    private function skus(array $filter): array
    {
        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en&' . http_build_query([
            'filter' => $filter,
        ]));
        self::assertResponseIsSuccessful();
        $skus = array_column($this->json()['_embedded']['hive_catalog_products'], 'sku');
        sort($skus);

        return $skus;
    }

    /**
     * @param array<string, string> $values property code => choice code
     */
    private function product(ProductType $type, string $sku, array $values, bool $enabled = true): void
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => $sku,
            'enabled' => $enabled,
            'values' => [
                'name' => $sku,
            ] + array_map(fn (string $code): string => $this->choices[$code], $values),
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->products[$sku] = $product->getId();
    }

    /**
     * @param list<string> $choices
     */
    private function property(string $label, array $choices): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute([
            'label' => $label,
            'type' => 'choice',
            'filterable' => true,
            'choices' => array_map(static fn (string $choice): array => [
                'label' => $choice,
            ], $choices),
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $attribute);
        foreach ($attribute->getChoices() as $choice) {
            $this->choices[$choice->getCode()] = $choice->getId();
        }

        return $attribute;
    }

    /**
     * @param array<string, string> $data
     */
    private function category(array $data, ?string $parent = null): string
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/categories?locale=en' . ($parent === null ? '' : '&parentId=' . $parent), $data);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        return (string) $this->json()['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
