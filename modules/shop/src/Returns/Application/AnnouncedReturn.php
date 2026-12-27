<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Returns\Domain\ReturnOrigin;
use Yiggle\Hive\Returns\Domain\ReturnReason;

/**
 * What somebody says comes back.
 *
 * @internal
 */
final readonly class AnnouncedReturn
{
    /**
     * @param array<int, int>|null $units by the id of the order line; null for everything that can come back
     */
    public function __construct(
        public ?array $units,
        public ReturnOrigin $origin,
        public ?ReturnReason $reason = null,
        public ?string $note = null,
        public bool $tellCustomer = true,
    ) {
    }
}
