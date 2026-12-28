<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

/**
 * Without Sulu: one website in the languages of the project.
 *
 * @internal
 */
final readonly class KernelPlaces implements SitePlacesInterface
{
    /**
     * @param list<string> $locales
     */
    public function __construct(
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
        #[Autowire(param: 'kernel.enabled_locales')]
        private array $locales,
    ) {
    }

    #[\Override]
    public function all(): array
    {
        return array_map(static fn (string $locale): SitePlace => new SitePlace('', $locale), array_values(array_unique([$this->defaultLocale, ...$this->locales])));
    }

    #[\Override]
    public function current(Request $request): ?SitePlace
    {
        return null;
    }
}
