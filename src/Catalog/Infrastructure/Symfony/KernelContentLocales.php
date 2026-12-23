<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Symfony;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;

/**
 * Without Sulu's webspaces: the locales the application enables, the default first.
 *
 * @internal
 */
final readonly class KernelContentLocales implements ContentLocalesInterface
{
    /**
     * @param list<string> $enabled
     */
    public function __construct(
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
        #[Autowire(param: 'kernel.enabled_locales')]
        private array $enabled = [],
    ) {
    }

    #[\Override]
    public function all(): array
    {
        $others = array_values(array_diff($this->enabled, [$this->defaultLocale]));
        sort($others);

        return [$this->defaultLocale, ...$others];
    }
}
