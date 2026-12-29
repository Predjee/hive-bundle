<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Yiggle\Hive\Shared\Application\Locale\SiteLocalesInterface;

/**
 * @internal
 */
final readonly class PlaceLocales implements SiteLocalesInterface
{
    public function __construct(
        private SitePlacesInterface $places,
    ) {
    }

    #[\Override]
    public function asWritten(string $locale): string
    {
        return array_find($this->places->all(), static fn (SitePlace $place): bool => strcasecmp($place->locale, $locale) === 0)->locale ?? $locale;
    }
}
