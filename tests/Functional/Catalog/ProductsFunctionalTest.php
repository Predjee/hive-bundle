<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductValues;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Tests\Support\Shared\QueryCounter;

/**
 * T-shirts: a shared description, a size per variant, a material the product sets and a variant may change, and an
 * EAN no two items share.
 */
final class ProductsFunctionalTest extends CatalogFunctionalTestCase
{
    private ProductType $type;

    /**
     * @var array<string, string> size code => choice id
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
        $material = $this->property([
            'label' => 'Material',
            'type' => 'text',
        ]);
        $ean = $this->property([
            'label' => 'EAN',
            'type' => 'text',
            'uniqueValues' => true,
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
                    'attribute' => $material->getId(),
                    'mode' => 'overridable',
                ],
                [
                    'attribute' => $ean->getId(),
                    'mode' => 'per_variant',
                ],
            ],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
    }

    public function testAProductWithThreeVariantsAndTranslatedValuesReadsBackResolved(): void
    {
        $product = $this->create();
        $this->dispatch(new ModifyProductMessage($product->getId(), ProductChange::of([
            'values' => [
                'name' => 'Klassiek T-shirt',
                'description' => 'Zacht katoen',
            ],
        ], 'nl')));
        $this->em->clear();

        $product = $this->load($product->getId());
        $values = $this->service(ProductValues::class);
        [$small, $medium] = $product->getVariants();
        self::assertCount(3, $product->getVariants());
        self::assertSame([
            'name' => 'Classic T-shirt',
            'description' => 'Soft cotton',
            'size' => $this->sizes['s'],
            'material' => 'Cotton',
            'ean' => '8710000000001',
            'pictures' => null,
        ], $values->normalised($product, $small, 'en'));
        self::assertSame('Zacht katoen', $values->normalised($product, $small, 'nl')['description']);
        self::assertSame('Linen', $values->normalised($product, $medium, 'en')['material'], 'A variant overrides the product\'s material.');
        self::assertTrue($values->of($product, $small, 'en')['material']->inherited);
        self::assertFalse($values->of($product, $medium, 'en')['material']->inherited);
    }

    public function testRulesOfTheTypeHoldOnEverySave(): void
    {
        $product = $this->create();

        $this->assertRefused(new ModifyProductMessage($product->getId(), ProductChange::of([
            'values' => [
                'ean' => '1',
            ],
        ], 'en')), 'value_not_here');
        $this->assertRefused(new ModifyProductMessage($product->getId(), ProductChange::of([
            'variants' => [$this->variant('s', 'A'), $this->variant('s', 'B')],
        ], 'en')), 'variant_exists');
        $this->assertRefused(new ModifyProductMessage($product->getId(), ProductChange::of([
            'variants' => [$this->variant('s', 'A'), $this->variant('m', 'A')],
        ], 'en')), 'sku_taken');
        $this->assertRefused(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'values' => [
                'name' => 'Copy',
            ],
            'variants' => [$this->variant('l', 'TS-S')],
        ], 'en')), 'sku_taken');
        $this->assertRefused(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'values' => [
                'name' => 'Copy',
            ],
            'variants' => [
                $this->variant('l', 'OTHER', [
                    'ean' => '8710000000001',
                ])],
        ], 'en')), 'value_taken');
    }

    public function testThePropertySetupStaysWhileProductsUseIt(): void
    {
        $this->create();
        $size = $this->em->getRepository(Attribute::class)->findOneBy([
            'code' => 'size',
        ]);
        self::assertInstanceOf(Attribute::class, $size);

        $this->assertRefused($this->modifyAttribute($size->getId(), [
            'type' => 'text',
        ], 'en'), 'property_has_values');
        $this->assertRefused($this->modifyAttribute($size->getId(), [
            'choices' => [[
                'code' => 'm',
                'label' => 'M',
            ], [
                'code' => 'l',
                'label' => 'L',
            ]],
        ], 'en'), 'choice_in_use');
    }

    public function testAProductWithFiftyVariantsLoadsInAFixedNumberOfQueries(): void
    {
        $sizes = [];
        foreach (range(1, 47) as $number) {
            $sizes[] = [
                'label' => 'Size ' . $number,
            ];
        }
        $size = $this->em->getRepository(Attribute::class)->findOneBy([
            'code' => 'size',
        ]);
        self::assertInstanceOf(Attribute::class, $size);
        $this->dispatch($this->modifyAttribute($size->getId(), [
            'choices' => [[
                'code' => 's',
                'label' => 'S',
            ], [
                'code' => 'm',
                'label' => 'M',
            ], [
                'code' => 'l',
                'label' => 'L',
            ], ...$sizes],
        ], 'en'));
        $variants = [];
        foreach ($this->em->getRepository(Attribute::class)->find($size->getId())?->getChoices() ?? [] as $index => $choice) {
            $variants[] = [
                'sku' => 'BIG-' . $index,
                'values' => [
                    'size' => $choice->getId(),
                    'ean' => 'E' . $index,
                ],
            ];
        }
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'values' => [
                'name' => 'Big',
            ],
            'variants' => $variants,
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->em->clear();

        QueryCounter::reset();
        $this->client->request('GET', '/admin/api/hive/catalog/products/' . $product->getId() . '?locale=en');

        self::assertResponseIsSuccessful();
        $form = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($form);
        self::assertIsArray($form['variants']);
        self::assertCount(50, $form['variants']);
        self::assertLessThanOrEqual(15, QueryCounter::count(), 'The form of a product loads in a fixed number of queries, whatever its variants.');
    }

    public function testManyProductsLoadInTheOrderAskedInTwoQueries(): void
    {
        $first = $this->create();
        $second = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'values' => [
                'name' => 'Second shirt',
            ],
            'variants' => [$this->variant('s', 'SECOND-S')],
        ], 'en')));
        self::assertInstanceOf(Product::class, $second);
        $this->em->clear();

        $repository = self::getContainer()->get(ProductRepositoryInterface::class);
        self::assertInstanceOf(ProductRepositoryInterface::class, $repository);
        QueryCounter::reset();
        $products = $repository->ofIds([$second->getId(), 'gone', $first->getId()]);

        self::assertSame([$second->getId(), $first->getId()], array_map(static fn (Product $product): string => $product->getId(), $products));
        self::assertSame(2, QueryCounter::count());
        self::assertCount(3, $products[1]->getVariants());
        self::assertSame(2, QueryCounter::count(), 'Variants and values come with the products.');
    }

    private function create(): Product
    {
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'values' => [
                'name' => 'Classic T-shirt',
                'description' => 'Soft cotton',
                'material' => 'Cotton',
            ],
            'variants' => [
                $this->variant('s', 'TS-S', [
                    'ean' => '8710000000001',
                ]),
                $this->variant('m', 'TS-M', [
                    'ean' => '8710000000002',
                    'material' => 'Linen',
                ]),
                $this->variant('l', 'TS-L', [
                    'ean' => '8710000000003',
                ]),
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product;
    }

    /**
     * @param array<string, string> $values
     *
     * @return array<string, mixed>
     */
    private function variant(string $size, string $sku, array $values = []): array
    {
        return [
            'sku' => $sku,
            'values' => [
                'size' => $this->sizes[$size],
            ] + $values,
        ];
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

    private function load(string $id): Product
    {
        $product = $this->service(ProductRepositoryInterface::class)->get($id);
        self::assertInstanceOf(Product::class, $product);

        return $product;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    private function assertRefused(object $message, string $reason): void
    {
        try {
            $this->dispatch($message);
            self::fail('The change was accepted.');
        } catch (\Throwable $exception) {
            $refusal = $exception->getPrevious() ?? $exception;
            self::assertTrue($refusal instanceof CatalogRuleViolation || $refusal instanceof InvalidAttributeInput, $exception::class . ': ' . $exception->getMessage());
            self::assertSame('yiggle_hive.catalog.error.' . $reason, $refusal->getMessage());
        } finally {
            $this->em->clear();
        }
    }
}
