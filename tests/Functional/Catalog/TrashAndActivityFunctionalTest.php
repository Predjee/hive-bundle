<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\RemoveProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductRestore;
use Yiggle\Hive\Catalog\Application\Product\ProductSnapshots;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Tests\Support\Catalog\RecordingCatalogActivityLog;
use Yiggle\Hive\Tests\Support\Catalog\TestItemFields;

final class TrashAndActivityFunctionalTest extends CatalogFunctionalTestCase
{
    public function testARemovedProductComesBackWithItsIdsVariantsValuesAndCategory(): void
    {
        $product = $this->shirt();
        $category = $this->category('Shirts');
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $product->getId() . '?locale=en', [
            'categories' => [$category],
        ]);
        self::assertResponseIsSuccessful();
        $variantIds = array_map(static fn (Variant $variant): string => $variant->getId(), $product->getVariants());
        TestItemFields::$shelves = [
            $variantIds[1] => 'B2',
        ];
        $snapshots = self::getContainer()->get(ProductSnapshots::class);
        self::assertInstanceOf(ProductSnapshots::class, $snapshots);
        $this->em->clear();
        $snapshot = json_decode((string) json_encode($snapshots->take($this->em->find(Product::class, $product->getId()) ?? self::fail())), true);
        self::assertIsArray($snapshot);

        $this->dispatch(new RemoveProductMessage($product->getId()));
        $this->em->clear();
        TestItemFields::$shelves = [];
        $restore = self::getContainer()->get(ProductRestore::class);
        self::assertInstanceOf(ProductRestore::class, $restore);
        $restored = $restore->restore($snapshot);
        $this->em->flush();
        $this->em->clear();

        self::assertSame($product->getId(), $restored->getId());
        self::assertSame([
            $variantIds[1] => 'B2',
        ], TestItemFields::$shelves, 'What another slice kept comes back.');
        $views = self::getContainer()->get(ProductViewProviderInterface::class);
        self::assertInstanceOf(ProductViewProviderInterface::class, $views);
        $view = $views->product($product->getId(), 'nl');
        self::assertSame(['Klassiek', 'Zacht katoen'], [$view?->name(), $view?->value('description')->text]);
        self::assertSame($variantIds, array_map(static fn (ProductView $variant): ?string => $variant->identity->variantId, $view->variants ?? []));
        self::assertSame(['S', 'M'], array_map(static fn (ProductView $variant): string => $variant->variantLabel(), $view->variants ?? []), 'A variant is told apart by its axis values.');
        $this->client->request('GET', '/admin/api/hive/catalog/products/' . $product->getId() . '?locale=en');
        self::assertSame([$category], json_decode((string) $this->client->getResponse()->getContent(), true)['categories'] ?? null);
    }

    public function testAProductWithItsOwnSearchEngineTextGoes(): void
    {
        $product = $this->shirt();
        $address = '/admin/api/hive/catalog/products/' . $product->getId() . '?locale=en';
        $this->client->jsonRequest('PUT', $address, [
            'seoSlug' => 'classic-shirt',
        ]);
        self::assertResponseIsSuccessful();

        $this->client->jsonRequest('DELETE', $address);

        self::assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
        $this->em->clear();
        self::assertNull($this->em->find(Product::class, $product->getId()));
    }

    public function testEditorsChangesAreRecordedAsActivities(): void
    {
        $product = $this->shirt();
        $this->dispatch(new RemoveProductMessage($product->getId()));

        $log = self::getContainer()->get(RecordingCatalogActivityLog::class);
        self::assertInstanceOf(RecordingCatalogActivityLog::class, $log);
        self::assertSame([
            'created hive_catalog_properties Description',
            'created hive_catalog_properties Size',
            'created hive_catalog_product_types T-shirt',
            'created hive_catalog_products Classic',
            'modified hive_catalog_products Klassiek',
            'removed hive_catalog_products Classic',
        ], $log->lines());
    }

    private function shirt(): Product
    {
        $description = $this->dispatch($this->createAttribute([
            'label' => 'Description',
            'type' => 'long_text',
            'translatable' => true,
        ], 'en'));
        $size = $this->dispatch($this->createAttribute([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ], [
                'label' => 'M',
            ]],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $description);
        self::assertInstanceOf(Attribute::class, $size);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $description->getId(),
            ], [
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $choices = [];
        foreach ($size->getChoices() as $choice) {
            $choices[$choice->getCode()] = $choice->getId();
        }
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Classic',
                'description' => 'Soft cotton',
            ],
            'variants' => [[
                'sku' => 'TS-S',
                'values' => [
                    'size' => $choices['s'],
                ],
            ], [
                'sku' => 'TS-M',
                'values' => [
                    'size' => $choices['m'],
                ],
            ]],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $product->getId() . '?locale=nl', [
            'value_name' => 'Klassiek',
            'value_description' => 'Zacht katoen',
        ]);
        self::assertResponseIsSuccessful();

        return $product;
    }

    private function category(string $name): string
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/categories?locale=en', [
            'name' => $name,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);

        return (string) json_decode((string) $this->client->getResponse()->getContent(), true)['id'];
    }
}
