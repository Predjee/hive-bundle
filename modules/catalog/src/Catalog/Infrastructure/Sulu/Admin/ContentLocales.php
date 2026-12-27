<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;

/**
 * The locales of every webspace, the default first.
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
        unset($locales[$this->defaultLocale]);
        ksort($locales);

        return [$this->defaultLocale, ...array_map(strval(...), array_keys($locales))];
    }
}
