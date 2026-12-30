<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SectionMetadata;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Product\ProductFormMetadataLoader;
use Yiggle\Hive\Tests\Support\Catalog\TestItemFields;
use Yiggle\Hive\Tests\Support\Catalog\TestProductTab;

/**
 * An editor adds a T-shirt with three sizes through the admin API, fills in Dutch, and reads it back.
 */
final class ProductAdminFunctionalTest extends CatalogFunctionalTestCase
{
    private ProductType $type;

    /**
     * @var array<string, string>
     */
    private array $sizes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $size = $this->property([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ], [
                'label' => 'M',
            ], [
                'label' => 'L',
            ]],
        ]);
        foreach ($size->getChoices() as $choice) {
            $this->sizes[$choice->getCode()] = $choice->getId();
        }
        $description = $this->property([
            'label' => 'Description',
            'type' => 'long_text',
            'translatable' => true,
        ]);
        $age = $this->property([
            'label' => 'Age',
            'type' => 'range',
        ]);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [
                [
                    'attribute' => $description->getId(),
                    'mode' => 'shared',
                ],
                [
                    'attribute' => $size->getId(),
                    'mode' => 'per_variant',
                    'required' => true,
                ],
                [
                    'attribute' => $age->getId(),
                    'mode' => 'overridable',
                ],
            ],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
        TestProductTab::$prices = [];
        TestItemFields::$shelves = [];
    }

    public function testAProductWithThreeVariantsAndTranslatedValues(): void
    {
        $created = $this->send('POST', '', [
            'productType' => $this->type->getId(),
            'value_name' => 'Classic T-shirt',
            'value_description' => 'Soft cotton',
            'value_age__from' => '4',
        ], 'en', Response::HTTP_CREATED);
        $id = (string) $created['id'];

        $this->send('PUT', '/' . $id, [
            'testPrice' => '12.50',
            'variants' => [
                [
                    'type' => 'variant',
                    'sku' => 'TS-S',
                    'enabled' => true,
                    'value_size' => $this->sizes['s'],
                ],
                [
                    'type' => 'variant',
                    'sku' => 'TS-M',
                    'enabled' => true,
                    'value_size' => $this->sizes['m'],
                    'value_age__from' => '6',
                ],
                [
                    'type' => 'variant',
                    'sku' => 'TS-L',
                    'enabled' => false,
                    'value_size' => $this->sizes['l'],
                ],
            ],
        ] + $created, 'en');
        $this->send('PUT', '/' . $id, [
            'value_name' => 'Klassiek T-shirt',
            'value_description' => 'Zacht katoen',
        ], 'nl');

        $english = $this->send('GET', '/' . $id, null, 'en');
        $dutch = $this->send('GET', '/' . $id, null, 'nl');
        self::assertSame('Classic T-shirt', $english['value_name']);
        self::assertSame('Klassiek T-shirt', $dutch['value_name']);
        self::assertSame('Zacht katoen', $dutch['value_description']);
        self::assertSame(['TS-S', 'TS-M', 'TS-L'], array_column($english['variants'], 'sku'));
        self::assertSame([$this->sizes['s'], $this->sizes['m'], $this->sizes['l']], array_column($english['variants'], 'value_size'));
        self::assertArrayNotHasKey('value_age__from', $english['variants'][0], 'A variant without its own age shows none.');
        self::assertSame('6', $english['variants'][1]['value_age__from']);
        self::assertSame('12.50', $english['testPrice'], 'The extra tab reads what it wrote.');

        self::assertSame([$id], array_column($this->send('GET', '?search=klassiek', null, 'en')['_embedded'][CatalogAdminKeys::RESOURCE_KEY_PRODUCTS] ?? [], 'id'), 'Its name in another language finds it.');
        self::assertSame([$id], array_column($this->send('GET', '?search=ts-m', null, 'en')['_embedded'][CatalogAdminKeys::RESOURCE_KEY_PRODUCTS] ?? [], 'id'), 'So does the number of a variant.');
        self::assertSame(['Classic T-shirt'], array_column($this->send('GET', '', null, 'de')['_embedded'][CatalogAdminKeys::RESOURCE_KEY_PRODUCTS] ?? [], 'name'), 'Not named in German yet, still recognised.');
        $list = $this->send('GET', '?search=classic', null, 'en');
        self::assertSame([[
            'comesLater' => false,
            'price' => null,
            'productType' => 'T-shirt',
            'completeness' => '1/1',
            'image' => null,
            'incompleteIn' => '',
            'missing' => [],
            'id' => $id,
            'name' => 'Classic T-shirt',
            'sku' => null,
            'enabled' => true,
            'variants' => 3,
            'filled' => 1,
            'required' => 1,
            'complete' => true,
            'hasDraft' => false,
            'imageId' => null,
            'onHand' => null,
            'stock' => null,
            'lowLeft' => null,
        ]], $list['_embedded'][CatalogAdminKeys::RESOURCE_KEY_PRODUCTS], 'The product holds one required value, its name; its variants count their own.');
    }

    public function testAnotherSliceKeepsFieldsWithTheProductAndEachVariant(): void
    {
        $created = $this->send('POST', '', [
            'productType' => $this->type->getId(),
            'value_name' => 'Classic T-shirt',
        ], 'en', Response::HTTP_CREATED);
        $row = static fn (string $sku, string $size): array => [
            'type' => 'variant',
            'sku' => $sku,
            'enabled' => true,
            'value_size' => $size,
        ];
        $saved = $this->send('PUT', '/' . $created['id'], [
            'testShelf' => 'A1',
            'variants' => [$row('TS-S', $this->sizes['s']) + [
                'testShelf' => 'B2',
            ], $row('TS-M', $this->sizes['m'])],
        ] + $created, 'en');

        self::assertSame('A1', $saved['testShelf']);
        self::assertSame(['B2', null], array_column($saved['variants'], 'testShelf'), 'New variants have their ids by then.');

        unset($saved['testShelf'], $saved['variants'][0]['testShelf']);
        $emptied = $this->send('PUT', '/' . $created['id'], $saved, 'en');
        self::assertSame([null, null, null], [$emptied['testShelf'], ...array_column($emptied['variants'], 'testShelf')]);
    }

    public function testAProductWithoutAnArticleNumberGetsOneFromItsName(): void
    {
        $mug = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Mug',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $mug);
        $add = fn (string $name): mixed => $this->send('POST', '', [
            'productType' => $mug->getId(),
            'value_name' => $name,
            'sku' => '',
        ], 'en', Response::HTTP_CREATED)['sku'];

        self::assertSame('BLUE-MUG', $add('Blue mug'));
        self::assertSame('BLUE-MUG-2', $add('Blue mug'));
        self::assertSame('MOK-NO-5-CREME', $add('Mok no. 5 (crème)'));
    }

    public function testTheFormFollowsTheProductType(): void
    {
        $created = $this->send('POST', '', [
            'productType' => $this->type->getId(),
            'value_name' => 'Classic T-shirt',
        ], 'en', Response::HTTP_CREATED);
        $loader = self::getContainer()->get(ProductFormMetadataLoader::class);
        self::assertInstanceOf(ProductFormMetadataLoader::class, $loader);

        $product = $loader->getMetadata(CatalogAdminKeys::FORM_PRODUCT, 'en', [
            'id' => $created['id'],
        ]);
        self::assertInstanceOf(FormMetadata::class, $product);
        self::assertSame('value_name', array_key_first($product->getItems()), 'What it is called comes first.');
        $name = $product->getItems()['value_name'];
        self::assertInstanceOf(FieldMetadata::class, $name);
        self::assertStringEndsWith(' *', (string) $name->getLabel('en'), 'Required, whatever language the content is in.');
        self::assertSame('', (string) $name->getDescription('en'));
        self::assertSame(['value_description', 'value_age__from', 'value_age__to', 'value_pictures'], $this->propertyFields($product));
        $variants = $product->getItems()['variants'];
        self::assertInstanceOf(SectionMetadata::class, $variants, 'Its variants are a section of the same page.');
        self::assertSame(['variantMaker', 'variants'], array_keys($variants->getItems()));
        $block = $variants->getItems()['variants'];
        self::assertInstanceOf(FieldMetadata::class, $block);
        self::assertSame(['sku', 'stock', 'enabled', 'testShelf', 'setParts', 'value_size', 'value_age__from', 'value_age__to'], array_keys($block->getTypes()['variant']->getItems()));
        $columns = $block->getOptions()['columns']->getValue();
        self::assertIsArray($columns);
        self::assertSame(['testShelf'], array_map(static fn (OptionMetadata $column): string => (string) $column->getName(), $columns), 'The table has a column for it.');
        self::assertArrayHasKey('testShelf', $product->getItems(), 'The product holds what its variants fall back to.');
        $extension = $product->getItems()['test_selling'] ?? null;
        self::assertInstanceOf(SectionMetadata::class, $extension, 'What another slice adds is a section of the page too.');
        self::assertSame(['testPrice'], array_keys($extension->getItems()));
    }

    /**
     * @return list<string>
     */
    private function propertyFields(?FormMetadata $form): array
    {
        self::assertInstanceOf(FormMetadata::class, $form);
        $names = [];
        foreach ($form->getItems() as $item) {
            if ($item instanceof SectionMetadata && ! \in_array($item->getName(), ['advanced', 'variants', 'search'], true) && ! str_starts_with($item->getName(), 'test_')) {
                array_push($names, ...array_map(strval(...), array_keys($item->getItems())));
            }
        }

        return $names;
    }

    /**
     * @param array<string, mixed>|null $data
     *
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, ?array $data, string $locale, int $status = Response::HTTP_OK): array
    {
        $separator = str_contains($path, '?') ? '&' : '?';
        $this->client->catchExceptions(false);
        $this->client->jsonRequest($method, '/admin/api/hive/catalog/products' . $path . $separator . 'locale=' . $locale, $data ?? []);
        self::assertResponseStatusCodeSame($status, (string) $this->client->getResponse()->getContent());

        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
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
}
