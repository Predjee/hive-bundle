<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Message;

/**
 * @internal
 */
final readonly class RetryHandoverMessage
{
    public function __construct(
        public string $orderId,
        public string $handoverId,
    ) {
    }
}
