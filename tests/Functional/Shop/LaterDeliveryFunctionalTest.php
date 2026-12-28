<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Submission\Domain\Model\Reservation;

/**
 * Made on order: nothing on the shelf, still for sale.
 */
final class LaterDeliveryFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testWhatIsSoldOutCanStillBeOrderedWithItsDeliveryTime(): void
    {
        $this->checkout();
        $this->stock(1);
        $terms = new Terms($this->shirt->getId(), $this->shirt->getId());
        $terms->deliverLater(14);
        $this->em->persist($terms);
        $this->em->flush();

        $this->open($this->small);
        self::assertSelectorTextNotContains('.hive-catalog-product__info', 'delivered in about');
        $this->fillCart(3);
        self::assertSelectorTextContains('.hive-cart__item', 'delivered in about 14 days');
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');

        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT on_hand FROM hive_catalog_stock WHERE item_id = ?', [$this->small]));
        $reservation = $this->em->getRepository(Reservation::class)->findAll()[0];
        self::assertSame([3, 2], [$reservation->getQuantity(), $reservation->getOverLimit()], 'Two are still to come in.');

        self::assertTrue($reservation->isAwaited());
        $this->client->request('GET', '/admin/api/hive/submissions/' . $this->onlyOrder()->getSubmission()->getUuid());
        $detail = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Still to come in: 2', $detail);
        self::assertStringNotContainsString('Sold out', $detail, 'Nobody else bought it.');

        $this->open($this->small);
        self::assertSelectorTextContains('.hive-catalog-product__info', 'Not in stock: delivered in about 14 days');
        self::assertSelectorTextNotContains('.hive-catalog-product__info', 'Available');
        self::assertSelectorExists('form.hive-shop-order');
        self::assertSelectorNotExists('.hive-stock-alert');

        $this->em->clear();
        foreach ($this->em->getRepository(Variant::class)->findAll() as $variant) {
            $this->em->persist($this->em->find(Stock::class, $variant->getId()) ?? Stock::count($variant->getProduct(), $variant, 0));
        }
        $this->em->flush();
        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('"comesLater":true', (string) $this->client->getResponse()->getContent(), 'The list does not call it sold out either.');
    }
}
