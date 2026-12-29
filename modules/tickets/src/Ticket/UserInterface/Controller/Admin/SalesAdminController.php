<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Ticket\Application\Admin\SalesView;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * How the sale of an event goes.
 *
 * @internal
 */
#[AsController]
final readonly class SalesAdminController
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private SalesView $view,
    ) {
    }

    #[Route('/admin/api/hive/ticket-events/{id}/sales', name: 'hive_ticket_event_sales', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(string $id): JsonResponse
    {
        return new JsonResponse($this->view->of($this->occasions->find($id) ?? throw new TicketNotFound()));
    }
}
