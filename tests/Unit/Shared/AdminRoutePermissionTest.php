<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * Every admin action declares the permission it needs, so a new route cannot be left open by forgetting a check.
 */
final class AdminRoutePermissionTest extends TestCase
{
    /**
     * Routes whose security context follows from what they are asked for, which their controller checks; and one that tells every editor two numbers.
     */
    private const array CHECKED_PER_REQUEST = [
        'hive_help',
        'hive_settings_schema',
        'hive_processing_notice',
    ];

    public function testEveryAdminRouteRequiresAPermission(): void
    {
        $unguarded = [];
        foreach ($this->adminRoutes() as $name => $guarded) {
            if (! $guarded && ! \in_array($name, self::CHECKED_PER_REQUEST, true)) {
                $unguarded[] = $name;
            }
        }

        self::assertSame([], $unguarded, 'Add #[RequiresPermission] to these admin routes.');
    }

    public function testTheRoutesCheckedPerRequestStillExistAndDeclareNothing(): void
    {
        $routes = $this->adminRoutes();

        foreach (self::CHECKED_PER_REQUEST as $name) {
            self::assertArrayHasKey($name, $routes);
            self::assertFalse($routes[$name], $name . ' declares a permission: remove it from the list.');
        }
    }

    /**
     * @return array<string, bool> whether each admin route declares a permission, by route name
     */
    private function adminRoutes(): array
    {
        $routes = [];
        foreach (new Finder()->files()->name('*.php')->in(Modules::in('src')) as $file) {
            $class = 'Yiggle\\Hive\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
            if (! class_exists($class)) {
                continue;
            }
            $reflection = new \ReflectionClass($class);
            $classRoute = self::route($reflection);
            $classGuarded = $reflection->getAttributes(RequiresPermission::class) !== [];
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $methodRoute = self::route($method);
                $route = $methodRoute ?? ($method->getName() === '__invoke' ? $classRoute : null);
                if ($route === null) {
                    continue;
                }
                $path = ($methodRoute === null ? '' : self::path($classRoute)) . self::path($route);
                if (str_starts_with($path, '/admin/')) {
                    $routes[(string) $route->name] = $classGuarded || $method->getAttributes(RequiresPermission::class) !== [];
                }
            }
        }

        return $routes;
    }

    private static function path(?Route $route): string
    {
        return \is_string($route?->path) ? $route->path : '';
    }

    /**
     * @param \ReflectionClass<object>|\ReflectionMethod $reflection
     */
    private static function route(\ReflectionClass|\ReflectionMethod $reflection): ?Route
    {
        $attributes = $reflection->getAttributes(Route::class);

        return $attributes === [] ? null : $attributes[0]->newInstance();
    }
}
