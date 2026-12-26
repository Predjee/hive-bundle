<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Product\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * The required properties of a product type changed: its products' completeness is counted again.
 *
 * @internal
 */
final readonly class RefreshCompleteness implements QueuedMessageInterface
{
    public function __construct(
        public string $productTypeId,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.completeness';
    }
}
