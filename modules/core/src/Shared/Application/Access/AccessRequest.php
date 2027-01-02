<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Access;

/**
 * What a gate asks.
 *
 * @api
 */
final readonly class AccessRequest
{
    /**
     * @param string      $key  which gate it is; compare a hash of it, never keep it
     * @param string      $code what was held in front of the reader
     * @param bool        $out  on the way out
     * @param string|null $id   the gate gave this to the scan, so the same one sent twice counts once
     */
    public function __construct(
        #[\SensitiveParameter]
        public string $key,
        public string $code,
        public bool $out = false,
        public ?string $id = null,
    ) {
    }
}
