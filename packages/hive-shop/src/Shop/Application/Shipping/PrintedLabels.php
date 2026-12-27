<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

/**
 * A page with a label per sheet, or the file itself when there is one.
 *
 * @api
 */
final readonly class PrintedLabels
{
    public function __construct(
        public string $content,
        public string $mimeType,
    ) {
    }
}
