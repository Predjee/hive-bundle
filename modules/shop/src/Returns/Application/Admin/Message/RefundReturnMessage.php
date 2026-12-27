<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\Message;

/**
 * @internal
 */
final readonly class RefundReturnMessage
{
    /**
     * @param list<int> $with positions of the order besides the goods, such as the delivery
     */
    public function __construct(
        public string $id,
        public array $with,
    ) {
    }
}
