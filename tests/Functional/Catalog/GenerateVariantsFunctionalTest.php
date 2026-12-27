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

/**
 * A T-shirt in four colours and five sizes.
 */
final class GenerateVariantsFunctionalTest extends CatalogFunctionalTestCase
{
    private string $productId;

    protected function setUp(): void
    {
        parent::setUp();
        $colour = $this->property('Colour', ['Red', 'Blue', 'Green', 'Black']);
        $size = $this->property('Size', ['XS', 'S', 'M', 'L', 'XL', '38', 'One size']);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $colour->getId(),
                'mode' => 'per_variant',
            ], [
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$colour->getId(), $size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Classic',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->productId = $product->getId();
    }

    public function testTwentyVariantsAreMadeAndGeneratingAgainMakesNone(): void
    {
        $this->post('/generate', [
            'axes' => [
                'colour' => ['red'],
                'size' => ['xs'],
            ],
            'skuPattern' => '{sku}/{size}',
        ]);
        $all = [
            'colour' => ['red', 'blue', 'green', 'black'],
            'size' => ['xs', 's', 'm', 'l', 'xl'],
        ];

        $variants = $this->post('/generate', [
            'axes' => $all,
        ])['variants'];
        self::assertCount(20, $variants, 'The red XS made first is not made again.');
        self::assertSame(['TS/XS', 'TS-RED-S'], [$variants[0]['sku'], $variants[1]['sku']]);
        self::assertTrue($variants[1]['complete']);

        self::assertCount(20, $this->post('/generate', [
            'axes' => $all,
        ])['variants']);
    }

    public function testTheArticleNumbersAreShownBeforeTheVariantsAreMade(): void
    {
        self::assertSame([
            'examples' => ['TS-RED-S', 'TS-RED-M'],
            'modelNumber' => 'TS',
        ], $this->post('/examples', [
            'combinations' => [['red', 's'], ['red', 'm']],
            'skuPattern' => '',
        ]));
        self::assertSame(['CLASSIC-S'], $this->post('/examples', [
            'combinations' => [['red', 's']],
            'skuPattern' => 'classic-{size}',
        ])['examples']);
        self::assertSame([], $this->em->getConnection()->fetchFirstColumn('SELECT id FROM hive_catalog_variants'), 'An example makes nothing.');
    }

    public function testASizeInDigitsIsReadInTheArticleNumber(): void
    {
        self::assertSame(['TS-RED-38', 'TS-RED-ONE-SIZE'], array_column($this->post('/generate', [
            'axes' => [
                'colour' => ['red'],
                'size' => ['38', 'one_size'],
            ],
        ])['variants'], 'sku'));
    }

    public function testSeveralVariantsChangeAtOnce(): void
    {
        $variants = $this->post('/generate', [
            'axes' => [
                'colour' => ['red', 'blue'],
                'size' => ['m'],
            ],
        ])['variants'];
        $ids = array_column($variants, 'id');

        $after = $this->post('/deactivate', [
            'ids' => [$ids[0]],
        ])['variants'];
        self::assertSame([false, true], array_column($after, 'enabled'));
        self::assertCount(1, $this->post('/remove', [
            'ids' => [$ids[1]],
        ])['variants']);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function post(string $path, array $data): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/products/' . $this->productId . '/variants' . $path . '?locale=en', $data);
        self::assertResponseStatusCodeSame(Response::HTTP_OK, (string) $this->client->getResponse()->getContent());

        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @param list<string> $choices
     */
    private function property(string $label, array $choices): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute([
            'label' => $label,
            'type' => 'choice',
            'choices' => array_map(static fn (string $choice): array => [
                'label' => $choice,
            ], $choices),
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $attribute);

        return $attribute;
    }
}
