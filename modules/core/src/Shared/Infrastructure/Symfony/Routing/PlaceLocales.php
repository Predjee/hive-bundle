<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Locale\SiteLocalesInterface;

/**
 * @internal
 */
final readonly class PlaceLocales implements SiteLocalesInterface
{
    public function __construct(
        private SitePlacesInterface $places,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale = 'en',
    ) {
    }

    #[\Override]
    public function asWritten(string $locale): string
    {
        return $this->find($locale) ?? $locale;
    }

    #[\Override]
    public function default(): string
    {
        return $this->find($this->defaultLocale) ?? array_first($this->places->all())->locale ?? $this->defaultLocale;
    }

    private function find(string $locale): ?string
    {
        return array_find($this->places->all(), static fn (SitePlace $place): bool => strcasecmp($place->locale, $locale) === 0)?->locale;
    }
}
