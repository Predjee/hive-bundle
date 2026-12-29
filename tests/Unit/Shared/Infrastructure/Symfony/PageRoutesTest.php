<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Symfony;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration\PageAddress;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\KernelPlaces;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PageAddresses;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PageRoutes;

final class PageRoutesTest extends TestCase
{
    public function testOneWebsiteGetsPlainRoutes(): void
    {
        $routes = $this->with([
            'cart' => [
                'nl' => '/winkelwagen',
            ],
            'catalog/search' => [
                'nl' => '/zoeken',
                'en' => '/search',
            ],
            'account' => [
                'nl' => '/mijn-account',
            ],
        ]);

        self::assertSame([
            'cart.nl' => '/winkelwagen',
            'section.nl' => '/mijn-account/{slug}',
            'section_save.nl' => '/mijn-account/{slug}',
            'search.nl' => '/zoeken',
            'search.en' => '/search',
        ], array_map(static fn (Route $route): string => $route->getPath(), array_filter($routes->all(), static fn (string $name): bool => str_contains($name, '.'), \ARRAY_FILTER_USE_KEY)));
        self::assertSame('', $routes->get('cart.nl')?->getCondition());
        self::assertSame('/_hive/{_locale}/cart', $routes->get('cart')?->getPath());
    }

    /**
     * A form without an address of its own is sent to the page it is on.
     */
    public function testAPageTakesWhatItsOwnFormSends(): void
    {
        $routes = $this->with([
            'account' => [
                'nl' => '/mijn-account',
            ],
        ]);

        self::assertSame(['POST'], $routes->get('section_save.nl')?->getMethods());
        self::assertNull($routes->get('cart_add.nl'));
    }

    public function testAPageNobodyKnowsIsNamedWithTheOnesThereAre(): void
    {
        $this->expectExceptionMessage('there is no page "basket". There are: account, cart, catalog/search.');
        $this->with([
            'basket' => [
                'nl' => '/mandje',
            ],
        ]);
    }

    public function testTwoPagesCannotShareAnAddress(): void
    {
        $this->expectExceptionMessage('"cart" and "account" are both at "/mijn"');
        $this->with([
            'cart' => [
                'nl' => '/mijn',
            ],
            'account' => [
                'nl' => '/mijn',
            ],
        ]);
    }

    #[DataProvider('addresses')]
    public function testWhatAnAddressLooksLike(mixed $address, bool $isWrong): void
    {
        self::assertSame($isWrong, PageAddress::isWrong($address));
    }

    /**
     * @return iterable<array{mixed, bool}>
     */
    public static function addresses(): iterable
    {
        yield ['/winkelwagen', false];
        yield ['/shop/your-cart', false];
        yield ['/корзина', false];
        foreach (['winkelwagen', '/', '/cart/', '//cart', '/_hive/cart', '/admin', '/{id}', '/a b', '/cart?x=1', null, 12] as $wrong) {
            yield [$wrong, true];
        }
        yield ['/administration', false];
    }

    /**
     * @param array<string, array<string, string>> $pages
     */
    private function with(array $pages): RouteCollection
    {
        $routes = new RouteCollection();
        $routes->add('cart', new Route('/_hive/{_locale}/cart', methods: ['GET']));
        $routes->add('cart_add', new Route('/_hive/{_locale}/cart/add', methods: ['POST']));
        $routes->add('section', new Route('/_hive/{_locale}/account/{slug}', methods: ['GET']));
        $routes->add('section_save', new Route('/_hive/{_locale}/account/{slug}', methods: ['POST']));
        $routes->add('search', new Route('/_hive/{_locale}/catalog/search'));
        $routes->add('webhook', new Route('/_hive/webhook/{provider}', methods: ['POST']));
        new PageRoutes(new PageAddresses($pages, [], new KernelPlaces('nl', ['en'])))->addTo($routes);

        return $routes;
    }
}
