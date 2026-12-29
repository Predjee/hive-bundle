<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Website;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Http\PageRoute;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Application\Times\TimeChangedMail;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\OccasionNotChanged;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;
use Yiggle\Hive\Ticket\UserInterface\Website\AskedTimes;
use Yiggle\Hive\Ticket\UserInterface\Website\ShownTicket;

/**
 * The tickets of one registration, order or sale, to show on a phone or to print, for whoever has the link from the mail.
 *
 * @internal
 */
final class TicketsController extends AbstractController
{
    private const string PATH = '/_hive/{_locale}/tickets/{of}';

    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly ShownTicket $shown,
        private readonly OtherTime $other,
        private readonly TimeChangedMail $mail,
        #[Autowire(service: 'yiggle_hive.uri_signer')]
        private readonly UriSigner $signer,
    ) {
    }

    /**
     * @param string $of the uuid of a registration or an order, or the id of a sale at the door
     */
    #[Route(self::PATH, name: 'hive_tickets_of', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['GET'])]
    public function __invoke(Request $request, string $of): Response
    {
        return $this->page($this->ofLink($request, $of), $request);
    }

    /**
     * `ticket` with a `day`: the times of that day, with a `part` its own. With a `time`: they come then, all who came at the same time.
     */
    #[Route(self::PATH, name: 'hive_tickets_time', requirements: [
        '_locale' => PageRoute::LOCALE,
    ], methods: ['POST'])]
    public function change(Request $request, string $of): Response
    {
        $tickets = $this->ofLink($request, $of);
        $asked = $request->getPayload();
        $ticket = array_find($tickets, static fn (Ticket $ticket): bool => $ticket->getId() === $asked->getString('ticket'));
        $part = $ticket?->getOccasion()->part($asked->getString('part'));
        if ($ticket === null || ! $this->other->isOpen($ticket, $part)) {
            return $this->page($tickets, $request);
        }
        $together = $this->other->together($ticket, $part);
        $offered = fn (): AskedTimes => new AskedTimes($ticket, $asked->getString('day'), $this->other->choices($ticket, \count($together), true, $asked->getString('day') ?: null, $part), $part);
        $time = array_find($offered()->times, static fn (TimeSlot $slot): bool => $slot->getId() === $asked->getString('time'));
        if ($time === null) {
            return $this->page($tickets, $request, $offered());
        }
        try {
            $this->other->change($together, $time);
            $this->mail->send($ticket, $time);
        } catch (OccasionNotChanged) {
            // Somebody else took the last places a moment ago: they see what is left.
            return $this->page($tickets, $request, $offered());
        }

        return new RedirectResponse($request->getUri(), Response::HTTP_SEE_OTHER);
    }

    /**
     * @return non-empty-list<Ticket>
     */
    private function ofLink(Request $request, string $of): array
    {
        $tickets = $this->signer->checkRequest($request) ? ($this->tickets->ofSubmission($of) ?: $this->tickets->ofSale($of)) : [];

        return $tickets === [] ? throw $this->createNotFoundException() : $tickets;
    }

    /**
     * @param non-empty-list<Ticket> $tickets
     */
    private function page(array $tickets, Request $request, ?AskedTimes $asked = null): Response
    {
        $response = $this->render('@YiggleHive/ticket/tickets.html.twig', [
            'hiveForm' => $tickets[0]->getSubmission()?->getForm(),
            'title' => $tickets[0]->getOccasion()->getTitle(),
            'tickets' => array_map(fn (Ticket $ticket): array => $this->shown->of($ticket, $request->getLocale(), $asked), $tickets),
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');
        // The address opens the tickets, so it goes to no other site.
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response->setPrivate();
    }
}
