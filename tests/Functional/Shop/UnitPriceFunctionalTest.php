<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * Coffee in bags: visitors compare the price per kilo.
 */
final class UnitPriceFunctionalTest extends ShopFunctionalTestCase
{
    public function testThePriceIsAlsoSaidPerUnitOfItsContents(): void
    {
        self::assertSame('€2.50 €10.00 per kg incl. VAT', $this->priceOf('250', 250));
    }

    public function testExactlyOneUnitIsNotSaidTwice(): void
    {
        self::assertSame('€9.00 incl. VAT', $this->priceOf('1000', 900));
    }

    public function testWithoutContentsThereIsNothingToCompare(): void
    {
        self::assertSame('€9.00 incl. VAT', $this->priceOf(null, 900));
    }

    private function priceOf(?string $grams, int $cents): string
    {
        $weight = $this->dispatch($this->createAttribute([
            'label' => 'Contents',
            'type' => 'measurement',
            'settings' => [
                'family' => 'weight',
                'unit' => 'g',
            ],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $weight);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Coffee',
            'attributes' => [[
                'attribute' => $weight->getId(),
            ]],
        ]), 'en', ProductTypeRolesInput::with(AttributeRole::Content, $weight->getId())));
        self::assertInstanceOf(ProductType::class, $type);
        $coffee = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'COF',
            'values' => [
                'name' => 'Beans',
                'contents' => $grams,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $coffee);
        $this->price($coffee->getId(), $cents);
        $this->em->clear();

        $page = $this->client->request('GET', '/test-catalog/products/' . $coffee->getId());
        self::assertResponseIsSuccessful();

        return trim((string) preg_replace('/\s+/u', ' ', $page->filter('.hive-catalog-price')->text()));
    }
}
