<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

/**
 * When a refund was asked for, whether its places go back on sale, and the key a repeated request carries again.
 *
 * @internal
 */
final readonly class RefundRequest
{
    public function __construct(
        public string $idempotencyKey,
        public \DateTimeImmutable $requestedAt,
        public bool $releasesPlaces = false,
    ) {
    }
}
