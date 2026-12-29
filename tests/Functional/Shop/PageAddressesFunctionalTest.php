<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;
use Yiggle\Hive\Shop\Application\Review\ReviewLink;
use Yiggle\Hive\Tests\Kernel\PagesTestKernel;

final class PageAddressesFunctionalTest extends ShopFunctionalTestCase
{
    private const string ORDER = '0192e7a0-0000-7000-8000-00000000f401';

    #[\Override]
    protected static function getKernelClass(): string
    {
        return PagesTestKernel::class;
    }

    #[DataProvider('visits')]
    public function testEveryWebsiteHasItsPagesWhereTheProjectPutThem(string $address, ?string $route, ?string $locale): void
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RequestMatcherInterface::class, $router);
        try {
            $found = $router->matchRequest(Request::create($address));
        } catch (ResourceNotFoundException) {
            $found = [];
        }

        self::assertSame([$route, $locale], [$found['_canonical_route'] ?? $found['_route'] ?? null, $found['_locale'] ?? null]);
    }

    /**
     * @return iterable<string, array{string, ?string, ?string}>
     */
    public static function visits(): iterable
    {
        yield 'with the language in the address' => ['https://coffee.example/nl/winkelwagen', 'hive_shop_cart', 'nl'];
        yield 'in another language' => ['https://coffee.example/en/basket', 'hive_shop_cart', 'en'];
        yield 'on a domain of its own' => ['https://tea.example/basket', 'hive_shop_cart', 'en'];
        yield 'a website with another address' => ['https://thee.example/theemand', 'hive_shop_cart', 'nl'];
        yield 'an address of the other website is free for a page in Sulu' => ['https://coffee.example/nl/theemand', null, null];
        yield 'and the other way round' => ['https://thee.example/winkelwagen', null, null];
        yield 'the same address in every language, by the prefix' => ['https://coffee.example/nl/later', 'hive_shop_wish_list', 'nl'];
        yield 'the same address in every language, by the domain' => ['https://thee.example/later', 'hive_shop_wish_list', 'nl'];
        yield 'and on the other domain' => ['https://tea.example/later', 'hive_shop_wish_list', 'en'];
        yield 'what comes after the address' => ['https://coffee.example/nl/beoordeling/' . self::ORDER, 'hive_shop_review', 'nl'];
        yield 'a language without an address' => ['https://coffee.example/en/beoordeling/' . self::ORDER, null, null];
        yield 'the old address' => ['https://thee.example/_hive/nl/cart', 'hive_shop_cart', 'nl'];
        yield 'the old address of a language without one' => ['https://coffee.example/_hive/en/review/' . self::ORDER, 'hive_shop_review', 'en'];
    }

    public function testAnActionStaysUnderHive(): void
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        foreach (['hive_shop_cart_add', 'hive_payment_webhook', 'hive_form'] as $name) {
            self::assertStringStartsWith('/_hive/', (string) $router->getRouteCollection()->get($name)?->getPath(), $name);
            self::assertNull($router->getRouteCollection()->get($name . '.nl'), $name);
        }
    }

    /**
     * A form without an address of its own is sent to the page it is on, such as the one to choose another time for a ticket.
     */
    public function testAPageTakesWhatItsOwnFormSends(): void
    {
        $router = self::getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        $routes = $router->getRouteCollection();
        $sent = 0;
        foreach ($routes->all() as $name => $route) {
            if (\in_array('GET', $route->getMethods(), true) || $route->getMethods() === [] || str_contains($name, '.')) {
                continue;
            }
            $page = array_find_key($routes->all(), static fn (Route $other, string $of): bool => $other->getPath() === $route->getPath() && \in_array('GET', $other->getMethods(), true) && $routes->get($of . '.nl') !== null);
            if ($page !== null) {
                ++$sent;
                self::assertSame($routes->get($page . '.nl')?->getPath(), $routes->get($name . '.nl')?->getPath(), $name);
            }
        }
        self::assertGreaterThan(0, $sent);
    }

    public function testLinksOnAPageLeadToTheAddressesOfThatWebsite(): void
    {
        $this->client->disableReboot();
        foreach ([
            'https://coffee.example/nl/winkelwagen' => ['/nl/winkelwagen', '/en/basket', '/nl/later'],
            'https://thee.example/theemand' => ['/theemand', '/basket', '/later'],
        ] as $address => $expected) {
            $this->client->request('GET', $address);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('html[lang="nl"]');
            $router = self::getContainer()->get('router');
            self::assertInstanceOf(RouterInterface::class, $router);
            self::assertSame($expected, [
                $router->generate('hive_shop_cart', [
                    '_locale' => 'nl',
                ]),
                $router->generate('hive_shop_cart', [
                    '_locale' => 'en',
                ]),
                $router->generate('hive_shop_wish_list', [
                    '_locale' => 'nl',
                ]),
            ]);
        }
    }

    /**
     * A mail does not know which website reads it, so it only uses an address that all of them have.
     */
    public function testALinkFromTheQueueOpensOnEveryWebsite(): void
    {
        $paths = self::getContainer()->get(WebsitePathsInterface::class);
        self::assertInstanceOf(WebsitePathsInterface::class, $paths);

        self::assertSame('/_hive/nl/cart', $paths->path('hive_shop_cart', [
            '_locale' => 'nl',
        ]));
    }

    public function testASignedLinkOfBeforeKeepsWorking(): void
    {
        $link = self::getContainer()->get(ReviewLink::class);
        self::assertInstanceOf(ReviewLink::class, $link);
        $path = $link->path(self::ORDER, 'nl');

        self::assertStringStartsWith('/_hive/nl/review/' . self::ORDER . '?', $path);
        self::assertTrue($link->isOurs($path));
        self::assertFalse($link->isOurs(str_replace('/_hive/nl/review', '/nl/beoordeling', $path)));
    }
}
