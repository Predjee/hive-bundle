<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\Door\TillView;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * What there is to sell at the door, with what is left and what came in today.
 *
 * @internal
 */
#[AsController]
final readonly class TillViewAdminController
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TillView $view,
    ) {
    }

    #[Route('/admin/api/hive/tickets/{id}/sales', name: 'hive_ticket_till', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function __invoke(string $id): JsonResponse
    {
        return new JsonResponse($this->view->of($this->occasions->find($id) ?? throw new TicketNotFound()));
    }
}
