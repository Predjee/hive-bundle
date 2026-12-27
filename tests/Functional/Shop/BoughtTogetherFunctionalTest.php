<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

final class BoughtTogetherFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testWhatCustomersBuyTogetherIsOfferedFromTheThirdOrderOn(): void
    {
        $this->checkout();
        $cap = $this->cap();
        foreach ([1, 2] as $_) {
            $this->buyBoth($cap);
        }
        $this->client->request('GET', '/test-catalog/products/' . $cap);
        self::assertSelectorNotExists('.hive-catalog-linked');

        $this->buyBoth($cap);
        $this->client->request('GET', '/test-catalog/products/' . $cap);
        self::assertSelectorTextContains('.hive-catalog-linked__title', 'Often bought together');
        self::assertSelectorTextContains('.hive-catalog-linked .hive-catalog-card', 'Classic');

        $this->add($cap, $cap);
        self::assertSelectorTextContains('.hive-cart__offer .hive-cart__name', 'Classic');
    }

    private function buyBoth(string $cap): void
    {
        $this->fillCart(1);
        $this->add($cap, $cap);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Thank you');
    }

    private function add(string $product, string $item): void
    {
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $product,
            'item' => $item,
            'units' => '1',
        ]);
        $this->client->followRedirect();
    }

    private function cap(): string
    {
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Headwear',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $cap = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => 'CAP',
            'values' => [
                'name' => 'Cap',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $cap);
        $this->price($cap->getId(), 1500);

        return $cap->getId();
    }
}
