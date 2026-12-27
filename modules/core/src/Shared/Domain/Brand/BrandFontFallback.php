<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * The generic family a reader falls back to when the font does not load.
 *
 * @api
 */
enum BrandFontFallback: string
{
    case SansSerif = 'sans-serif';
    case Serif = 'serif';
    case Monospace = 'monospace';
}
