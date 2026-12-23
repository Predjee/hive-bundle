<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * The handler returns the product.
 *
 * @internal
 */
final readonly class CopyProductLanguageMessage
{
    public function __construct(
        public string $productId,
        public string $from,
        public string $to,
        public bool $overwrite,
    ) {
    }
}
