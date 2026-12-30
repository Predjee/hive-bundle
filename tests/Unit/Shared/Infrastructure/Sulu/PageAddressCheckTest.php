<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Sulu;

use PHPUnit\Framework\TestCase;
use Sulu\Route\Domain\Repository\RouteRepositoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Url\PageAddressCheck;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\PageAddresses;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlace;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlacesInterface;

final class PageAddressCheckTest extends TestCase
{
    public function testOnlyAPageThatIsHiddenIsNamed(): void
    {
        $routes = new RouteCollection();
        $routes->add('cart', new Route('/_hive/{_locale}/cart'));
        $routes->add('tickets_of', new Route('/_hive/{_locale}/tickets/{of}'));
        $router = self::createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routes);
        // An editor has a page at both.
        $pages = self::createStub(RouteRepositoryInterface::class);
        $pages->method('existBy')->willReturn(true);
        $places = new class() implements SitePlacesInterface {
            #[\Override]
            public function all(): array
            {
                return [new SitePlace('website', 'en')];
            }

            #[\Override]
            public function current(Request $request): ?SitePlace
            {
                return null;
            }
        };

        $results = new PageAddressCheck(new PageAddresses([
            'cart' => [
                '*' => '/cart',
            ],
            'tickets' => [
                '*' => '/tickets',
            ],
        ], [], $places), $pages, $router)->check();

        self::assertCount(1, $results);
        self::assertSame(CheckStatus::Warning, $results[0]->status);
        self::assertStringStartsWith('/cart ', $results[0]->message);
    }
}
