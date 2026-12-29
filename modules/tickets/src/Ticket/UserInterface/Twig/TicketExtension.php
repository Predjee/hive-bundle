<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * `hive_tickets(submissionUuid)`: how many tickets there are, and the page with them.
 *
 * @internal
 */
final class TicketExtension extends AbstractExtension
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly TicketLinkInterface $link,
    ) {
    }

    #[\Override]
    public function getFunctions(): array
    {
        return [new TwigFunction('hive_tickets', $this->ticketsOf(...))];
    }

    /**
     * @return array{count: int, url: string}|null
     */
    public function ticketsOf(string $submissionUuid): ?array
    {
        $tickets = array_values(array_filter($this->tickets->ofSubmission($submissionUuid), static fn (Ticket $ticket): bool => $ticket->getState() === TicketState::Valid));
        $submission = ($tickets[0] ?? null)?->getSubmission();
        $url = $submission === null ? null : $this->link->of($submission);

        return $url === null ? null : [
            'count' => \count($tickets),
            'url' => $url,
        ];
    }
}
