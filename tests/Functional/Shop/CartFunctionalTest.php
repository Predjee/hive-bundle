<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Shop\Domain\Model\Cart;
use Yiggle\Hive\Shop\Domain\Model\Price;
use Yiggle\Hive\Shop\Domain\Model\Terms;

/**
 * A cart with a T-shirt in two sizes, from the product's page to a cart nobody comes back to.
 */
final class CartFunctionalTest extends ShopFunctionalTestCase
{
    public function testAVariantGoesFromItsPageIntoTheCart(): void
    {
        $small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);

        $this->open();
        self::assertSelectorNotExists('.hive-shop-order');
        self::assertSelectorTextContains('.hive-catalog-order__hint', 'Choose an option');

        $this->open($small);
        $this->client->submitForm('Add to cart', [
            'units' => '2',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();

        self::assertSelectorTextContains('.hive-shop-notice', 'Classic · S is in your cart (2).');
        self::assertSelectorTextContains('.hive-cart__name', 'Classic · S');
        self::assertSelectorTextContains('.hive-cart__total', '€40.00');
        self::assertStringContainsString('no-store', (string) $this->client->getResponse()->headers->get('Cache-Control'));
        self::assertSame('2', $this->client->getCookieJar()->get('hive_cart_units')?->getValue());
        self::assertTrue($this->client->getCookieJar()->get('hive_cart')?->isHttpOnly());
    }

    public function testNumbersChangeAndALineIsRemoved(): void
    {
        [$small, $large] = $this->bothInCart();

        $this->change([
            $small => '3',
        ]);
        self::assertSelectorTextContains('.hive-cart__total', '€80.00');

        $this->change([
            $small => 'many',
            $large => '',
            'someone-elses' => '4',
        ]);
        self::assertSelectorTextContains('.hive-cart__total', '€80.00');

        $this->client->submitForm('Remove');
        $this->client->followRedirect();
        self::assertSelectorCount(1, '.hive-cart__line');
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');

        $this->change([
            $large => '0',
        ]);
        self::assertSelectorTextContains('.hive-catalog-empty', 'Your cart is empty.');
    }

    public function testWhatTheBrowserSaysAboutPriceAndProductCountsForNothing(): void
    {
        $small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);

        $this->add($small, [
            'price' => '1',
            'units' => '-5',
        ]);
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');

        $this->add('no-such-item');
        self::assertSelectorTextContains('.hive-shop-notice', 'cannot be ordered');
        // The product itself is no item: its variants are.
        $this->add($this->shirt->getId());
        self::assertSelectorTextContains('.hive-shop-notice', 'cannot be ordered');
        self::assertSelectorCount(1, '.hive-cart__line');
    }

    public function testAChangedPriceIsSaidUntilTheVisitorChangesTheLine(): void
    {
        [$small] = $this->bothInCart();
        $this->price($this->shirt->getId(), 2500, 'now');

        $this->cart();
        self::assertSelectorTextContains('.hive-cart__note', 'The price changed from €20.00 to €25.00.');
        self::assertSelectorTextContains('.hive-cart__total', '€50.00');

        // The page was opened before the price changed, so the visitor has not seen the new one.
        $this->change([
            $small => '2',
        ], [
            'seen' => [
                $small => '2000',
            ],
        ]);
        self::assertSelectorCount(2, '.hive-cart__note');

        $this->change([
            $small => '2',
        ], [
            'seen' => [
                $small => '2500',
            ],
        ]);
        self::assertSelectorCount(1, '.hive-cart__note');
    }

    public function testNoMoreUnitsThanAreLeft(): void
    {
        $small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);
        $this->stock($small, 3);

        $this->add($small, [
            'units' => '5',
        ]);
        self::assertSelectorTextContains('.hive-shop-notice', 'no more than 3 of Classic · S');
        self::assertSelectorTextContains('.hive-cart__note', 'Only 3 left.');

        $this->stock($small, 1);
        $this->cart();
        self::assertSelectorTextContains('.hive-cart__note', 'Only 1 left. Lower the quantity to order.');

        $this->stock($small, 0);
        $this->cart();
        self::assertSelectorTextContains('.hive-cart__note', 'Sold out.');
        self::assertSelectorTextContains('.hive-cart__total', '€0.00');
        $this->add($small);
        self::assertSelectorTextContains('.hive-shop-notice', 'cannot be ordered');
    }

    public function testADisabledVariantStaysVisibleAndCountsForNothing(): void
    {
        $this->bothInCart();
        $this->em->createQuery('UPDATE Yiggle\Hive\Catalog\Domain\Model\Variant v SET v.enabled = false WHERE v.id = :id')->setParameter('id', $this->shirt->getVariants()[0]->getId())->execute();
        $this->em->clear();

        $this->cart();

        self::assertSelectorCount(2, '.hive-cart__line');
        self::assertSelectorTextContains('.hive-cart__line.is-unavailable', 'Classic · S');
        self::assertSelectorTextContains('.hive-cart__line.is-unavailable .hive-cart__note', 'no longer available');
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');
        self::assertSame('1', $this->client->getCookieJar()->get('hive_cart_units')?->getValue());
    }

    public function testAnotherSiteCannotChangeTheCart(): void
    {
        $small = $this->shirt->getVariants()[0]->getId();
        $this->price($this->shirt->getId(), 2000);

        foreach ([[
            'HTTP_SEC_FETCH_SITE' => 'cross-site',
        ], [
            'HTTP_ORIGIN' => 'https://evil.example',
        ]] as $headers) {
            $this->client->request('POST', '/_hive/en/cart/add', [
                'product' => $this->shirt->getId(),
                'item' => $small,
            ], server: $headers);
            self::assertResponseStatusCodeSame(403);
        }
        self::assertSame(0, $this->em->getRepository(Cart::class)->count([]));
    }

    public function testTheCartSpeaksTheLanguageOfItsAddress(): void
    {
        $this->client->request('GET', '/_hive/nl/cart');

        self::assertSelectorTextContains('.hive-catalog-empty', 'Je winkelwagen is leeg.');
        self::assertNull($this->client->getCookieJar()->get('hive_cart'));
    }

    public function testCartsNobodyUsesAndPricesOfRemovedProductsAreCleanedUp(): void
    {
        $this->bothInCart();
        $cart = $this->em->getRepository(Cart::class)->findOneBy([]);
        self::assertInstanceOf(Cart::class, $cart);
        $cart->used(new \DateTimeImmutable('-31 days'));
        $this->em->persist(new Price('gone', 'gone', 'EUR', 100, new \DateTimeImmutable('-1 day')));
        $this->em->persist(new Terms('gone', 'gone'));
        $this->em->flush();

        $command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('yiggle:hive:clean-shop'));
        $command->execute([]);

        self::assertStringContainsString('Deleted 1 unused cart(s) and the prices of 1 removed product(s).', $command->getDisplay());
        $this->cart();
        self::assertSelectorExists('.hive-catalog-empty');
        self::assertSame(1, $this->em->getRepository(Price::class)->count([]));
        self::assertSame(0, $this->em->getRepository(Terms::class)->count([]));
    }

    private function stock(string $itemId, int $units): void
    {
        $stock = $this->em->find(Stock::class, $itemId);
        $stock?->recount($units);
        $variant = $this->em->find(Variant::class, $itemId);
        self::assertInstanceOf(Variant::class, $variant);
        $this->em->persist($stock ?? Stock::count($variant->getProduct(), $variant, $units));
        $this->em->flush();
    }

    /**
     * @return list<string> the two items, one unit each at 20 euros
     */
    private function bothInCart(): array
    {
        $this->price($this->shirt->getId(), 2000);
        $ids = [];
        foreach ($this->shirt->getVariants() as $variant) {
            $this->add($variant->getId());
            $ids[] = $variant->getId();
        }

        return $ids;
    }

    /**
     * @param array<string, string> $more
     */
    private function add(string $itemId, array $more = []): void
    {
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->shirt->getId(),
            'item' => $itemId,
        ] + $more);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    /**
     * @param array<string, string> $units
     * @param array<string, mixed>  $more
     */
    private function change(array $units, array $more = []): void
    {
        $this->client->request('POST', '/_hive/en/cart', [
            'units' => $units,
        ] + $more);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    private function cart(): void
    {
        $this->client->request('GET', '/_hive/en/cart');
        self::assertResponseIsSuccessful();
    }
}
