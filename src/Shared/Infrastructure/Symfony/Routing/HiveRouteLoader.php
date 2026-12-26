<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\Config\Loader\Loader;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\RouteCollection;

/**
 * @internal Loads the bundle's website or admin routes, plus the controller directories that enabled modules add
 * through `yiggle_hive.routing.module_directories`.
 *
 * Hosts keep importing config/routes/website.yaml and config/routes/admin.yaml, which point here.
 */
final class HiveRouteLoader extends Loader
{
    public const string TYPE = 'yiggle_hive';

    private const array ROUTE_SETS = ['website', 'admin'];

    /**
     * @param array<string, list<string>> $moduleDirectories route set => controller directories
     */
    public function __construct(
        #[Autowire(param: ModuleRoutes::PARAMETER)]
        private readonly array $moduleDirectories,
        #[Autowire(param: 'kernel.environment')]
        ?string $env = null,
    ) {
        parent::__construct($env);
    }

    #[\Override]
    public function load(mixed $resource, ?string $type = null): RouteCollection
    {
        if (! \in_array($resource, self::ROUTE_SETS, true)) {
            throw new \InvalidArgumentException(\sprintf('Unknown Yiggle Hive route set "%s", use "website" or "admin".', \is_string($resource) ? $resource : get_debug_type($resource)));
        }

        $routes = new RouteCollection();
        foreach ($this->moduleDirectories[$resource] ?? [] as $directory) {
            $routes->addCollection($this->importDirectory($directory));
        }

        return $routes;
    }

    #[\Override]
    public function supports(mixed $resource, ?string $type = null): bool
    {
        return $type === self::TYPE;
    }

    private function importDirectory(string $directory): RouteCollection
    {
        $routes = $this->import($directory, 'attribute');
        if (! $routes instanceof RouteCollection) {
            throw new \LogicException(\sprintf('Importing "%s" did not return a route collection.', $directory));
        }

        return $routes;
    }
}
