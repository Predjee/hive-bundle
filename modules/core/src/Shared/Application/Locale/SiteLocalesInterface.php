<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Locale;

/**
 * The languages as the site writes them.
 *
 * @internal
 */
interface SiteLocalesInterface
{
    /**
     * PHP makes `en_GB` of the `en_gb` of a webspace, and under that name Sulu finds no address for the links in the
     * layout of the site.
     */
    public function asWritten(string $locale): string;
}
