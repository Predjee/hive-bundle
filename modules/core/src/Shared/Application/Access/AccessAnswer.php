<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Access;

/**
 * Whether the gate opens.
 *
 * @api
 */
final readonly class AccessAnswer
{
    /**
     * @param string $reason a word for the display of the gate, such as `welcome` or `already_in`; nothing about who it is
     */
    public function __construct(
        public bool $open,
        public string $reason,
    ) {
    }
}
