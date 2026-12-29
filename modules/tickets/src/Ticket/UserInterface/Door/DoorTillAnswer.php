<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\HttpFoundation\Request;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * What was sold a moment ago. The page is for the customer, who scans it to keep the tickets.
 *
 * @internal
 */
final readonly class DoorTillAnswer
{
    public function __construct(
        private DoorList $list,
        private TicketPicture $picture,
        private TicketLinkInterface $link,
    ) {
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     *
     * @return array<string, mixed>
     */
    public function of(array $tickets, Request $request): array
    {
        $sale = $tickets[0]->getSale() ?? throw new TicketNotFound();
        $page = $this->link->ofSale($sale, $request->getSchemeAndHttpHost(), $request->getLocale());

        return [
            'sale' => $sale->getId(),
            'page' => $page,
            'picture' => 'data:image/svg+xml;base64,' . base64_encode($this->picture->svg($page)),
            'tickets' => $this->list->rows(array_map(static fn (Ticket $ticket): string => $ticket->getId(), $tickets), $request->getLocale()),
        ];
    }
}
