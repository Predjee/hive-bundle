<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ticket\Application\Admin\Message\ChangeTime;
use Yiggle\Hive\Ticket\Application\Admin\Message\SavePlan;
use Yiggle\Hive\Ticket\Application\Admin\PlanEditor;
use Yiggle\Hive\Ticket\Application\Admin\TimeEditor;
use Yiggle\Hive\Ticket\Application\Planning\TimesFollowPlan;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
final readonly class PlanHandlers
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlanEditor $editor,
        private TimesFollowPlan $times,
        private TimeEditor $time,
    ) {
    }

    /**
     * @return int how many times are new
     */
    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function save(SavePlan $message): int
    {
        $occasion = $this->occasions->find($message->occasionId) ?? throw new TicketNotFound();
        $part = $message->partId === null ? null : $occasion->part($message->partId) ?? throw new TicketNotFound();

        return $this->occasions->exclusively($occasion, function () use ($occasion, $part, $message): int {
            if ($message->crowd !== null) {
                ($part ?? $occasion)->limitCrowd($message->crowd->most, $message->crowd->stay);
            }

            return $this->times->follow($occasion, $part, $this->editor->change($occasion, $part, $message->rules));
        });
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function changeTime(ChangeTime $message): TimeSlot
    {
        $slot = $this->occasions->slot($message->slotId) ?? throw new TicketNotFound();
        $this->time->change($slot, $message->input);

        return $slot;
    }
}
