<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\Message;

/**
 * @internal
 */
final readonly class ChangePlaceMessage
{
    public function __construct(
        public string $id,
        public string $code,
        public bool $isReserve,
    ) {
    }
}
