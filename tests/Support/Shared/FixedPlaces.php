<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Shared;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlace;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlacesInterface;

/**
 * Two webspaces: `coffee` with a language in the address, and `tea` with a domain for each. The host says which one is visited.
 */
final class FixedPlaces implements SitePlacesInterface
{
    #[\Override]
    public function all(): array
    {
        return [
            new SitePlace('coffee', 'en', 'en/'),
            new SitePlace('coffee', 'nl', 'nl/'),
            new SitePlace('tea', 'en'),
            new SitePlace('tea', 'nl'),
        ];
    }

    #[\Override]
    public function current(Request $request): ?SitePlace
    {
        return match ($request->getHost()) {
            'coffee.example' => new SitePlace('coffee', str_starts_with($request->getPathInfo(), '/nl') ? 'nl' : 'en', str_starts_with($request->getPathInfo(), '/nl') ? 'nl/' : 'en/'),
            'tea.example' => new SitePlace('tea', 'en'),
            'thee.example' => new SitePlace('tea', 'nl'),
            default => null,
        };
    }
}
