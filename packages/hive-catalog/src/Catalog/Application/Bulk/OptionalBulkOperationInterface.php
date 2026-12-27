<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

/**
 * An operation that only some installations have a use for.
 *
 * @internal
 */
interface OptionalBulkOperationInterface extends BulkOperationInterface
{
    public function isOffered(): bool;
}
