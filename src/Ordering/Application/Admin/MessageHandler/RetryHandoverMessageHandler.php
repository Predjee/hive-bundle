<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\MessageHandler;

use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Application\Admin\Message\RetryHandoverMessage;
use Yiggle\Hive\Ordering\Application\Handover\OrderNews;
use Yiggle\Hive\Ordering\Domain\Repository\OrderHandoverRepositoryInterface;

/**
 * The caller checked the permissions and the access to the form.
 *
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class RetryHandoverMessageHandler
{
    public function __construct(
        private OrderHandoverRepositoryInterface $handovers,
        private OrderNews $news,
        private ClockInterface $clock,
    ) {
    }

    /**
     * A second click finds nothing left to try.
     */
    public function __invoke(RetryHandoverMessage $message): void
    {
        foreach ($this->handovers->ofOrder($message->orderId) as $handover) {
            if ($handover->getSystem() === $message->system && $handover->isStuck()) {
                $handover->tryAgain($this->clock->now());
                $this->handovers->save($handover);
                $this->news->tell($message->orderId);
            }
        }
    }
}
