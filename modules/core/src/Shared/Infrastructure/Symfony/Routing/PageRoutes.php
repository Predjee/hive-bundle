<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Yiggle\Hive\Shared\Application\Url\HivePage;

/**
 * Gives the pages their own addresses, beside the ones under `/_hive`, which always keep working. The names stay, as Symfony itself
 * finds the route of a language by the name without it.
 *
 * @internal
 */
final readonly class PageRoutes
{
    private const string START = '/_hive/{_locale}/';

    /**
     * What Symfony allows a placeholder.
     */
    private const int NAME_LENGTH = 32;

    public function __construct(
        private PageAddresses $addresses,
    ) {
    }

    /**
     * @param bool $everywhere only addresses that are the same on every website, for a link that is made without one
     */
    public function addTo(RouteCollection $routes, bool $everywhere = false): void
    {
        $pages = $this->addresses->all();
        $used = [];
        $shown = self::shown($routes);
        foreach ($routes->all() as $name => $route) {
            $page = \in_array($route->getPath(), $shown, true) ? self::pageOf($route, array_keys($pages)) : null;
            if ($page !== null) {
                $used[$page] = true;
                $this->addLanguages($routes, $name, $page, $everywhere);
            }
        }
        $unknown = array_diff_key($pages, $used);
        if ($unknown !== []) {
            throw new \InvalidArgumentException(\sprintf('yiggle_hive.pages: there is no page "%s". There are: %s.', implode('", "', array_keys($unknown)), implode(', ', self::known($routes))));
        }
    }

    private function addLanguages(RouteCollection $routes, string $name, string $page, bool $everywhere): void
    {
        $route = $routes->get($name) ?? throw new \LogicException(\sprintf('There is no route "%s".', $name));
        foreach ($this->addresses->all()[$page] as $locale => $webspaces) {
            $added = $this->route($route, $page, $locale, $webspaces);
            if ($added !== null && ! ($everywhere && $added->hasRequirement(self::placeholder($page, $locale)))) {
                $routes->add($name . '.' . $locale, $added->setDefault('_canonical_route', $name));
            }
        }
    }

    public static function placeholder(string $page, string $locale): string
    {
        $name = 'hive_' . preg_replace('/\W/', '_', $page . '_' . $locale);

        return \strlen($name) <= self::NAME_LENGTH ? $name : 'hive_' . hash('xxh32', $name);
    }

    public static function underHive(string $page, string $locale): string
    {
        return ltrim(str_replace('{_locale}', $locale, self::START), '/') . $page;
    }

    /**
     * @param array<string, list<string>> $webspaces
     */
    private function route(Route $route, string $page, string $locale, array $webspaces): ?Route
    {
        $paths = array_values(array_unique(array_merge(...array_values($webspaces))));
        if ($paths === []) {
            return null;
        }
        $rest = substr($route->getPath(), \strlen(self::START . $page));
        $added = clone $route;
        $added->setDefault('_locale', $locale)->setDefault(HivePage::ATTRIBUTE, $page)->setRequirement('_locale', preg_quote($locale));
        if (\count($paths) === 1 && ! \in_array([], $webspaces, true)) {
            return $added->setPath('/' . $paths[0] . $rest)->setCondition($this->isShared($page, $locale, $paths[0]) ? self::condition($page, $locale, "'" . $paths[0] . "'") : '');
        }
        // One website has it elsewhere than another: which one, says the request, see PageAddressListener.
        $name = self::placeholder($page, $locale);

        return $added->setPath('/{!' . $name . '}' . $rest)
            ->setDefault($name, self::underHive($page, $locale))
            ->setRequirement($name, implode('|', array_map(preg_quote(...), [...$paths, self::underHive($page, $locale)])))
            ->setCondition(self::condition($page, $locale, "params['" . $name . "']"));
    }

    private static function condition(string $page, string $locale, string $path): string
    {
        return \sprintf("service('hive_pages').isHere(request, '%s', '%s', %s)", $page, $locale, $path);
    }

    /**
     * Two languages on domains of their own can have the page at the same address.
     */
    private function isShared(string $page, string $locale, string $path): bool
    {
        return array_any(
            $this->addresses->all()[$page],
            static fn (array $webspaces, string $other): bool => $other !== $locale && \in_array($path, array_merge(...array_values($webspaces)), true),
        );
    }

    /**
     * What somebody can open. A form on such a page is sent to the address of the page itself, so what takes it has that address as well.
     *
     * @return list<string>
     */
    private static function shown(RouteCollection $routes): array
    {
        return array_values(array_map(
            static fn (Route $route): string => $route->getPath(),
            array_filter($routes->all(), static fn (Route $route): bool => $route->getMethods() === [] || \in_array('GET', $route->getMethods(), true)),
        ));
    }

    /**
     * @param list<string> $pages
     */
    private static function pageOf(Route $route, array $pages): ?string
    {
        $found = array_filter($pages, static fn (string $page): bool => str_starts_with($route->getPath() . '/', self::START . $page . '/'));
        usort($found, static fn (string $one, string $other): int => \strlen($other) <=> \strlen($one));

        return $found[0] ?? null;
    }

    /**
     * @return list<string>
     */
    private static function known(RouteCollection $routes): array
    {
        $pages = [];
        foreach (self::shown($routes) as $path) {
            if (preg_match('#^' . preg_quote(self::START, '#') . '([^{]+?)(?:/\{.*)?$#', $path, $match) === 1) {
                $pages[] = $match[1];
            }
        }
        sort($pages);

        return array_values(array_unique($pages));
    }
}
