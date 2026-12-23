<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Website;

use Sulu\Route\Application\Routing\Matcher\RouteDefaultsProviderInterface;
use Sulu\Route\Domain\Model\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * Sends a product's or a category's route to its page.
 *
 * @internal
 */
final readonly class CatalogRouteDefaults implements RouteDefaultsProviderInterface
{
    public const string TAG = 'sulu_route.route_defaults_provider';

    #[\Override]
    public function getDefaults(Route $route): array
    {
        return $route->getResourceKey() === CatalogAdminKeys::RESOURCE_KEY_CATEGORIES ? [
            '_controller' => CategoryPageController::class,
            'categoryId' => $route->getResourceId(),
        ] : [
            '_controller' => ProductPageController::class,
            'productId' => $route->getResourceId(),
        ];
    }
}
