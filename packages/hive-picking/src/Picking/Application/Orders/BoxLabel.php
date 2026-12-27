<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * @api
 */
final readonly class BoxLabel
{
    public function __construct(
        public string $content,
        public string $mimeType,
    ) {
    }
}
