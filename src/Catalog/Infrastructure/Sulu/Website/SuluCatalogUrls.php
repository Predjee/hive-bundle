<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Route\Application\Routing\Generator\RouteGeneratorInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * @internal
 */
final readonly class SuluCatalogUrls implements CatalogUrlsInterface
{
    public function __construct(
        private CatalogRoutes $routes,
        private RouteGeneratorInterface $generator,
    ) {
    }

    #[\Override]
    public function url(string $resourceKey, string $id, string $locale): ?string
    {
        $address = $this->routes->addressOf($resourceKey, $id, $locale);

        return $address === null ? null : $this->generator->generate($address, $locale);
    }
}
