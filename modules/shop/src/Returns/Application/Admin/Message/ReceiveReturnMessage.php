<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application\Admin\Message;

/**
 * @internal
 */
final readonly class ReceiveReturnMessage
{
    /**
     * @param array<int, int> $received by the id of the order line
     * @param array<int, int> $sellable by the id of the order line
     */
    public function __construct(
        public string $id,
        public array $received,
        public array $sellable,
        public bool $tellCustomer,
    ) {
    }
}
