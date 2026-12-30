<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveOccasion;
use Yiggle\Hive\Ticket\Application\Admin\Message\SaveOccasion;
use Yiggle\Hive\Ticket\Application\Admin\OccasionEditor;
use Yiggle\Hive\Ticket\Application\Admin\TicketProductsInterface;
use Yiggle\Hive\Ticket\Application\Places\InUse;
use Yiggle\Hive\Ticket\Application\Planning\PlanCopy;
use Yiggle\Hive\Ticket\Application\Planning\TimesFollowPlan;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * @internal
 */
final readonly class OccasionHandlers
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private InUse $inUse,
        private OccasionEditor $editor,
        private TimesFollowPlan $times,
        private PlanCopy $plan,
        private ?TicketProductsInterface $products = null,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function save(SaveOccasion $message): Occasion
    {
        $occasion = $message->id === null ? new Occasion($message->input->title) : $this->occasion($message->id);
        $kinds = $this->editor->change($occasion, $message->input);
        if ($message->id === null) {
            $this->occasions->add($occasion);
            $this->plan->onto($occasion, $message->copyOf, $message->input->parts);
        } else {
            // It may offer more days now.
            $this->times->all($occasion);
        }
        foreach ($message->input->kinds as $kind) {
            $this->products?->sellAs($kinds[$kind->id], $kind->skus);
        }

        return $occasion;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveOccasion $message): void
    {
        $occasion = $this->occasion($message->id);
        if ($this->inUse->of($occasion) !== []) {
            throw OccasionNotChanged::because('has_tickets', $occasion->getTitle());
        }
        $this->occasions->remove($occasion);
    }

    private function occasion(string $id): Occasion
    {
        return $this->occasions->find($id) ?? throw new TicketNotFound();
    }
}
