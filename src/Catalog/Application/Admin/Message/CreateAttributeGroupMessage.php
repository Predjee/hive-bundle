<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Message;

/**
 * The handler returns the new entity.
 *
 * @internal
 */
final readonly class CreateAttributeGroupMessage
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public array $data,
        public string $locale,
    ) {
    }
}
