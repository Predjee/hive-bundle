<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouteCollection;
use Yiggle\Hive\Shared\Application\Url\WebsitePathsInterface;

/**
 * Builds paths from the bundle's own website route set, loaded through the same loader the router uses, so the path
 * is the one the website kernel serves whichever kernel asks.
 *
 * @internal
 */
final class WebsitePaths implements WebsitePathsInterface
{
    private ?UrlGeneratorInterface $generator = null;

    public function __construct(
        #[Autowire(service: 'routing.loader')]
        private readonly LoaderInterface $loader,
    ) {
    }

    #[\Override]
    public function path(string $route, array $parameters): string
    {
        return $this->generator()->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_PATH);
    }

    private function generator(): UrlGeneratorInterface
    {
        if ($this->generator === null) {
            $routes = $this->loader->load(HiveRouteLoader::EVERYWHERE, HiveRouteLoader::TYPE);
            \assert($routes instanceof RouteCollection);
            $this->generator = new UrlGenerator($routes, new RequestContext());
        }

        return $this->generator;
    }
}
