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
use Yiggle\Hive\Tests\Support\Catalog\TestItemFields;

final class CopyProductFunctionalTest extends CatalogFunctionalTestCase
{
    private string $productId;

    protected function setUp(): void
    {
        parent::setUp();
        $description = $this->property([
            'label' => 'Description',
            'type' => 'long_text',
            'translatable' => true,
        ]);
        $ean = $this->property([
            'label' => 'EAN',
            'type' => 'text',
            'uniqueValues' => true,
        ]);
        $size = $this->property([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ], [
                'label' => 'M',
            ]],
        ]);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $description->getId(),
            ], [
                'attribute' => $ean->getId(),
            ], [
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $sizes = [];
        foreach ($size->getChoices() as $choice) {
            $sizes[$choice->getCode()] = $choice->getId();
        }
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'TS',
            'externalId' => 'ERP-1',
            'values' => [
                'name' => 'Classic',
                'description' => 'Soft cotton',
                'ean' => '8712345678906',
            ],
            'variants' => [[
                'sku' => 'TS-S',
                'values' => [
                    'size' => $sizes['s'],
                ],
            ], [
                'sku' => 'TS-M',
                'values' => [
                    'size' => $sizes['m'],
                ],
            ]],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->productId = $product->getId();
    }

    public function testADuplicateHasWhatOtherSlicesKeepWithEachItem(): void
    {
        $this->client->request('GET', '/admin/api/hive/catalog/products/' . $this->productId . '?locale=en');
        $original = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($original);
        TestItemFields::$shelves = [
            $this->productId => 'A1',
            $original['variants'][1]['id'] => 'B2',
        ];

        $copy = $this->post('/copy', [
            'sku' => 'TS2',
            'withVariants' => true,
        ], Response::HTTP_CREATED);

        self::assertSame(['A1', null, 'B2'], [$copy['testShelf'], ...array_column($copy['variants'], 'testShelf')]);
    }

    public function testADuplicateHasTheValuesANewNumberAndNoUniqueValues(): void
    {
        $copy = $this->post('/copy', [
            'sku' => 'TS2',
            'withVariants' => true,
        ], Response::HTTP_CREATED);

        self::assertNotSame($this->productId, $copy['id']);
        self::assertSame(['TS2', null, 'Classic', 'Soft cotton'], [$copy['sku'], $copy['externalId'], $copy['value_name'], $copy['value_description']]);
        self::assertEmpty($copy['value_ean'] ?? null, 'A unique value is not copied.');
        self::assertSame(['TS2-S', 'TS2-M'], array_column($copy['variants'], 'sku'));
        $plain = $this->post('/copy', [
            'sku' => 'TS3',
            'withVariants' => false,
        ], Response::HTTP_CREATED);
        self::assertSame([], $plain['variants']);
    }

    public function testALanguageIsCopiedIntoEmptyValuesOrOverEveryValue(): void
    {
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $this->productId . '?locale=nl', [
            'value_name' => 'Klassiek',
        ]);
        self::assertResponseIsSuccessful();

        $filled = $this->post('/copy-language', [
            'from' => 'en',
        ], Response::HTTP_OK, 'nl');
        self::assertSame(['Klassiek', 'Soft cotton'], [$filled['value_name'], $filled['value_description']]);

        $replaced = $this->post('/copy-language', [
            'from' => 'en',
            'overwrite' => true,
        ], Response::HTTP_OK, 'nl');
        self::assertSame('Classic', $replaced['value_name']);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function post(string $path, array $data, int $status, string $locale = 'en'): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/products/' . $this->productId . $path . '?locale=' . $locale, $data);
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
