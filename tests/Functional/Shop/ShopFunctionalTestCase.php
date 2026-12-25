<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Tests\Functional\Catalog\CatalogFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\ShopTestKernel;

/**
 * The shop with a T-shirt in two sizes.
 */
abstract class ShopFunctionalTestCase extends CatalogFunctionalTestCase
{
    protected Product $shirt;

    protected function setUp(): void
    {
        parent::setUp();
        $size = $this->dispatch($this->createAttribute([
            'label' => 'Size',
            'type' => 'choice',
            'choices' => [[
                'label' => 'S',
            ], [
                'label' => 'M',
            ]],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $size);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'T-shirt',
            'attributes' => [[
                'attribute' => $size->getId(),
                'mode' => 'per_variant',
            ]],
            'axes' => [$size->getId()],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $shirt = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'TS',
            'values' => [
                'name' => 'Classic',
            ],
            'variants' => array_map(static fn (int $index): array => [
                'sku' => 'TS-' . $index,
                'values' => [
                    'size' => $size->getChoices()[$index]->getId(),
                ],
            ], [0, 1]),
        ], 'en')));
        self::assertInstanceOf(Product::class, $shirt);
        $this->shirt = $shirt;
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopTestKernel::class;
    }

    protected function price(string $itemId, int $cents, string $since = '-1 hour'): void
    {
        $this->em->persist(new Price($this->shirt->getId() === $itemId || $this->isVariant($itemId) ? $this->shirt->getId() : $itemId, $itemId, 'EUR', $cents, new \DateTimeImmutable($since)));
        $this->em->flush();
    }

    protected function isVariant(string $itemId): bool
    {
        return array_any($this->shirt->getVariants(), static fn (\Yiggle\Hive\Catalog\Domain\Model\Variant $variant): bool => $variant->getId() === $itemId);
    }

    protected function open(?string $variantId = null): void
    {
        $this->client->request('GET', '/test-catalog/products/' . $this->shirt->getId() . ($variantId === null ? '' : '?variant=' . $variantId));
        self::assertResponseIsSuccessful();
    }
}
