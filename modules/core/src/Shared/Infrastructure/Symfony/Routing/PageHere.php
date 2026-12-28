<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\HttpFoundation\Request;

/**
 * Whether the website that is visited has the page at this address, so one website never takes an address of another.
 *
 * @internal
 */
final readonly class PageHere
{
    public function __construct(
        private PageAddresses $addresses,
        private SitePlacesInterface $places,
    ) {
    }

    public function isHere(Request $request, string $page, string $locale, string $path): bool
    {
        $place = $this->places->current($request);
        if ($place === null) {
            return true;
        }
        if ($place->locale !== $locale && \in_array($path, $this->addresses->at($page, $place->locale, $place->webspace), true)) {
            return false;
        }
        $own = $this->addresses->at($page, $locale, $place->webspace);

        return $own === [] ? $path === PageRoutes::underHive($page, $locale) : \in_array($path, $own, true);
    }
}
