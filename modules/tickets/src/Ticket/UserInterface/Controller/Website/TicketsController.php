<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\UserInterface\Website\ShownTicket;

/**
 * The tickets of one registration, order or sale, to show on a phone or to print, for whoever has the link from the mail.
 *
 * @internal
 */
final class TicketsController extends AbstractController
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly ShownTicket $shown,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private readonly UriSigner $signer,
    ) {
    }

    /**
     * @param string $of the uuid of a registration or an order, or the id of a sale at the door
     */
    #[Route('/_hive/{_locale}/tickets/{of}', name: 'hive_tickets_of', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request, string $of): Response
    {
        $tickets = $this->signer->checkRequest($request) ? ($this->tickets->ofSubmission($of) ?: $this->tickets->ofSale($of)) : [];
        if ($tickets === []) {
            throw $this->createNotFoundException();
        }
        $response = $this->render('@YiggleHive/ticket/tickets.html.twig', [
            'title' => $tickets[0]->getOccasion()->getTitle(),
            'tickets' => array_map(fn (Ticket $ticket): array => $this->shown->of($ticket, $request->getLocale()), $tickets),
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');
        // The address opens the tickets, so it goes to no other site.
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response->setPrivate();
    }
}
