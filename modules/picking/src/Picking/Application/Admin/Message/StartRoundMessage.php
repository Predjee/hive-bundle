<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Admin\Message;

/**
 * @internal
 */
final readonly class StartRoundMessage
{
    /**
     * @param list<string> $orderIds
     */
    public function __construct(
        public array $orderIds,
        public ?int $pickerId,
    ) {
    }
}
