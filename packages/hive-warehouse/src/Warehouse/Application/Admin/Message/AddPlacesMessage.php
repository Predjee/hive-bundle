<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Application\Admin\Message;

/**
 * One place, or a series up to the last code.
 *
 * @internal
 */
final readonly class AddPlacesMessage
{
    public function __construct(
        public string $from,
        public string $to,
        public bool $isReserve,
    ) {
    }
}
