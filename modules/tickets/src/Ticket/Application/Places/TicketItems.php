<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Places;

use Yiggle\Hive\Submission\Application\Availability\SubmissionItemsInterface;
use Yiggle\Hive\Submission\Application\Entries\CountedEntriesInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Application\Plan\ChosenTickets;
use Yiggle\Hive\Ticket\Application\Plan\TicketPlan;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * The places of a registration that its answers do not count themselves: a time chosen once for a family of four takes four, and so does a kind the form
 * gives everybody.
 *
 * @internal
 */
final readonly class TicketItems implements SubmissionItemsInterface
{
    public function __construct(
        private TicketPlan $plan,
        private CountedEntriesInterface $entries,
    ) {
    }

    #[\Override]
    public function items(SubmissionInterface $submission): array
    {
        $needed = [];
        foreach ($this->plan->of($submission) as $ticket) {
            array_push($needed, ...array_map(static fn (Kind $kind): string => $kind->getId(), $ticket->kinds));
            array_push($needed, ...array_map(static fn (TimeSlot $slot): string => $slot->getId(), $ticket->slots));
        }
        $counted = $needed === [] ? [] : array_count_values($this->countedByAnswers($submission));
        $items = [];
        foreach (array_count_values($needed) as $id => $places) {
            $more = $places - ($counted[$id] ?? 0);
            if ($more > 0) {
                $items[TicketPlaces::reference((string) $id)->value] = $more;
            }
        }

        return $items;
    }

    /**
     * @return list<string>
     */
    private function countedByAnswers(SubmissionInterface $submission): array
    {
        $chosen = ChosenTickets::limited($this->entries->choices($submission));
        foreach (array_keys($this->entries->questions($submission->getForm())) as $question) {
            foreach ($this->entries->of($submission, (string) $question) as $entry) {
                $chosen = [...$chosen, ...ChosenTickets::limited($entry->choices)];
            }
        }

        return $chosen;
    }
}
