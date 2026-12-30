<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;

/**
 * The languages of the webspaces as they write them, first that of the site when a webspace has it. The `en` a new Sulu
 * project starts with is no language of a site in `en_gb`.
 *
 * @internal
 */
final readonly class ContentLocales implements ContentLocalesInterface
{
    public function __construct(
        private WebspaceManagerInterface $webspaces,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    #[\Override]
    public function all(): array
    {
        $locales = [];
        foreach ($this->webspaces->getAllLocalesByWebspaces() as $localizations) {
            foreach (array_keys($localizations) as $locale) {
                $locales[(string) $locale] = true;
            }
        }
        ksort($locales);
        $all = array_map(strval(...), array_keys($locales));
        $first = array_find($all, fn (string $locale): bool => strcasecmp($locale, $this->defaultLocale) === 0) ?? $all[0] ?? $this->defaultLocale;

        return [$first, ...array_values(array_diff($all, [$first]))];
    }
}
