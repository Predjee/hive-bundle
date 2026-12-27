<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Route\Application\Routing\Generator\RouteGeneratorInterface;
use Symfony\Contracts\Service\ResetInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * @internal
 */
final class SuluCatalogUrls implements CatalogUrlsInterface, ResetInterface
{
    /**
     * @var array<string, ?string> by resource, id and locale
     */
    private array $prepared = [];

    public function __construct(
        private readonly CatalogRoutes $routes,
        private readonly RouteGeneratorInterface $generator,
        private readonly WebspaceOfLink $webspace,
    ) {
    }

    #[\Override]
    public function url(string $resourceKey, string $id, string $locale): ?string
    {
        $key = self::key($resourceKey, $id, $locale);
        $address = \array_key_exists($key, $this->prepared) ? $this->prepared[$key] : $this->routes->addressOf($resourceKey, $id, $locale);

        return $address === null ? null : $this->generator->generate($address, $locale, $this->webspace->key($locale));
    }

    #[\Override]
    public function prepare(string $resourceKey, array $ids, string $locale): void
    {
        $addresses = $this->routes->addressesOf($resourceKey, $ids, $locale);
        foreach ($ids as $id) {
            $this->prepared[self::key($resourceKey, $id, $locale)] = $addresses[$id] ?? null;
        }
    }

    #[\Override]
    public function reset(): void
    {
        $this->prepared = [];
    }

    private static function key(string $resourceKey, string $id, string $locale): string
    {
        return $resourceKey . ' ' . $id . ' ' . $locale;
    }
}
