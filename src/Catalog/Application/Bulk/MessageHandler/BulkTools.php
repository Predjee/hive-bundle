<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk\MessageHandler;

use Yiggle\Hive\Catalog\Application\Category\Placements;
use Yiggle\Hive\Catalog\Application\Product\CompletenessRecorder;
use Yiggle\Hive\Catalog\Application\Product\ValueWriter;

/**
 * What a product editor writes through, and what follows a change.
 *
 * @internal
 */
final readonly class BulkTools
{
    public function __construct(
        public ValueWriter $values,
        public Placements $placements,
        public CompletenessRecorder $completeness,
    ) {
    }
}
