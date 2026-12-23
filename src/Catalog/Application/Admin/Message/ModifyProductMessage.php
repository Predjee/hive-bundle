<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * The handler returns the changed product.
 *
 * @internal
 */
final readonly class ModifyProductMessage
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public string $id,
        public array $data,
        public string $locale,
    ) {
    }
}
