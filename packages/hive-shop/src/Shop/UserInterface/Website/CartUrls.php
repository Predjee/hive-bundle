<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Website;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Shop\UserInterface\Controller\Website\CartPageController;

/**
 * The cart's addresses in a language; null at a host that does not load the bundle's website routes.
 *
 * @internal
 */
final readonly class CartUrls
{
    public function __construct(
        private UrlGeneratorInterface $routes,
    ) {
    }

    /**
     * @param array<string, string> $query
     */
    public function to(string $locale, string $route = CartPageController::ROUTE, array $query = []): ?string
    {
        try {
            return $this->routes->generate($route, [
                '_locale' => $locale,
            ] + $query);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
