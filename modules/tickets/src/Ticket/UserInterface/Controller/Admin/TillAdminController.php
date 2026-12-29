<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\EditorsInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\SellAtDoor;
use Yiggle\Hive\Ticket\Application\Admin\Message\TakeBackSale;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\PaidWith;

/**
 * Selling at the door.
 *
 * @internal
 */
#[AsController]
final readonly class TillAdminController
{
    private const string PATH = '/admin/api/hive/tickets/{id}/sales';

    public function __construct(
        private DoorList $list,
        private TicketPicture $picture,
        private TicketLinkInterface $link,
        private AdminCommands $commands,
        private EditorsInterface $editors,
    ) {
    }

    /**
     * `{kind, time, quantity, paidWith}`. The page is for the customer, who scans it to keep the tickets.
     */
    #[Route(self::PATH, name: 'hive_ticket_sell', methods: ['POST'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function sell(string $id, Request $request): JsonResponse
    {
        $data = $request->getPayload();
        /** @var list<Ticket> $tickets */
        $tickets = $this->commands->send(new SellAtDoor($id, $data->getString('kind'), $data->getString('time') ?: null, $data->getInt('quantity', 1), $data->getEnum('paidWith', PaidWith::class, PaidWith::Cash), $this->editors->current()));
        $sale = $tickets[0]->getSale() ?? throw new TicketNotFound();

        $page = $this->link->ofSale($sale, $request->getSchemeAndHttpHost(), $request->getLocale());

        return new JsonResponse([
            'sale' => $sale->getId(),
            'page' => $page,
            'picture' => 'data:image/svg+xml;base64,' . base64_encode($this->picture->svg($page)),
            'tickets' => $this->list->rows(array_map(static fn (Ticket $ticket): string => $ticket->getId(), $tickets), $request->getLocale()),
        ], Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{sale}', name: 'hive_ticket_sale_take_back', methods: ['DELETE'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function takeBack(string $sale): JsonResponse
    {
        $this->commands->send(new TakeBackSale($sale));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
