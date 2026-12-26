<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Shop\Domain\Model\Wish;

/**
 * Products for another day, without an account.
 */
final class WishListFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string ADDRESS = '/_hive/en/wish-list';

    public function testAVisitorKeepsAProductAndOrdersItLater(): void
    {
        $this->client->disableReboot();
        $this->checkout();
        $this->client->request('GET', self::ADDRESS);
        self::assertSelectorTextContains('.hive-catalog-empty', 'Nothing on your wish list yet.');
        self::assertResponseNotHasCookie('hive_wishes');

        $this->open($this->small);
        $this->client->submitForm('Keep on my wish list');
        self::assertResponseHasCookie('hive_wishes');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-shop-notice', 'It is on your wish list.');
        self::assertBrowserCookieValueSame('hive_wishes_count', '1');
        self::assertSelectorTextContains('.hive-wishes', 'Classic · S');

        $this->open($this->small);
        $this->client->submitForm('Keep on my wish list');
        self::assertSame(1, $this->em->getRepository(Wish::class)->count([]), 'It is on the list once.');

        $this->client->followRedirect();
        $this->client->submitForm('Add to cart');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__lines', 'Classic');
        $this->client->request('GET', self::ADDRESS);
        $this->client->submitForm('Remove');
        $this->client->followRedirect();
        self::assertSelectorNotExists('.hive-wishes');
    }

    public function testAProductWithoutAChosenVariantIsKeptAsSuch(): void
    {
        $this->client->disableReboot();
        $this->checkout();
        $this->open();
        $this->client->submitForm('Keep on my wish list');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-wishes', 'Classic');
        self::assertSelectorNotExists('.hive-wishes form[action$="/cart/add"]', 'A size has to be chosen first.');
    }

    public function testNobodyTakesFromAnotherList(): void
    {
        $this->client->disableReboot();
        $this->checkout();
        $this->open($this->small);
        $this->client->submitForm('Keep on my wish list');
        $wish = $this->em->getRepository(Wish::class)->findAll()[0];
        self::assertStringStartsWith('browser:', $wish->getOwner());

        $this->client->getCookieJar()->clear();
        $this->client->request('POST', self::ADDRESS . '/remove', [
            'wish' => $wish->getId(),
        ]);
        self::assertSame(1, $this->em->getRepository(Wish::class)->count([]));

        $this->client->request('POST', self::ADDRESS . '/add', [
            'product' => $this->shirt->getId(),
        ], server: [
            'HTTP_SEC_FETCH_SITE' => 'cross-site',
        ]);
        self::assertResponseStatusCodeSame(403);
    }
}
