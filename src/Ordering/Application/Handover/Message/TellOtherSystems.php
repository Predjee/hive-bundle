<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Handover\Message;

use Yiggle\Hive\Shared\Application\Queue\QueuedMessageInterface;

/**
 * @internal
 */
final readonly class TellOtherSystems implements QueuedMessageInterface
{
    /**
     * @param string|null $orderId null for every order that is due
     */
    public function __construct(
        public ?string $orderId = null,
    ) {
    }

    #[\Override]
    public function label(): string
    {
        return 'yiggle_hive.processing.message.handover';
    }
}
