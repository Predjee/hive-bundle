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
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketTermsRepositoryInterface;

/**
 * The tickets of one registration, to show on a phone or to print, for whoever has the link from the mail.
 *
 * @internal
 */
final class TicketsController extends AbstractController
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly TicketTermsRepositoryInterface $terms,
        private readonly TicketPicture $picture,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private readonly UriSigner $signer,
    ) {
    }

    #[Route('/_hive/{_locale}/tickets/{submission}', name: 'hive_tickets_of', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request, string $submission): Response
    {
        $tickets = $this->signer->checkRequest($request) ? $this->tickets->ofSubmission($submission) : [];
        if ($tickets === []) {
            throw $this->createNotFoundException();
        }
        $form = $tickets[0]->getSubmission()->getForm();
        $terms = $this->terms->ofForm($form->getUuid());
        $response = $this->render('@YiggleHive/ticket/tickets.html.twig', [
            'title' => $form->getTitle(),
            'rule' => $terms?->getRule()->value,
            'from' => $terms?->getValidFrom(),
            'until' => $terms?->getValidUntil(),
            'tickets' => array_map(fn (Ticket $ticket): array => [
                'name' => $ticket->getHolder(),
                'kind' => $ticket->getKind(),
                'code' => $ticket->getCode(),
                'state' => $ticket->getState()->value,
                'days' => $ticket->days(),
                'picture' => $this->picture->svg($ticket->getCode()),
            ], $tickets),
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');
        // The address opens the tickets, so it goes to no other site.
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response->setPrivate();
    }
}
