<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\Routing;

/**
 * One website in one language: the pages of a webspace begin there.
 *
 * @internal
 */
final readonly class SitePlace
{
    /**
     * @param string $prefix what comes before every path there, such as `nl/`; empty when the domain says the language
     */
    public function __construct(
        public string $webspace,
        public string $locale,
        public string $prefix = '',
    ) {
    }

    public function path(string $page): string
    {
        return $this->prefix . ltrim($page, '/');
    }
}
