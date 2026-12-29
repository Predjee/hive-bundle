<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * What there are tickets for, with how many came today.
 *
 * @internal
 */
#[AsController]
final readonly class OccasionListAdminController
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TicketRepositoryInterface $tickets,
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    #[Route('/admin/api/hive/tickets', name: 'hive_ticket_events', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(): JsonResponse
    {
        $now = $this->clock->now();
        $counts = $this->tickets->counts($this->day->of($now));

        return new JsonResponse([
            'events' => array_map(static fn (Occasion $occasion): array => [
                'id' => $occasion->getId(),
                'title' => $occasion->getTitle(),
                'calledOff' => $occasion->isCalledOff(),
                'over' => $occasion->isOverAt($now),
                'made' => $counts[$occasion->getId()]['made'] ?? 0,
                'in' => $counts[$occasion->getId()]['in'] ?? 0,
            ], $this->occasions->all()),
        ]);
    }
}
