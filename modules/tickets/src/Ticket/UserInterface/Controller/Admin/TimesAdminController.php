<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\ChangeTime;
use Yiggle\Hive\Ticket\Application\Admin\Message\MakeTimes;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveTimes;
use Yiggle\Hive\Ticket\Application\Admin\OccasionView;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\Admin\TimeInput;
use Yiggle\Hive\Ticket\Application\Admin\TimesInput;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * The times people can choose to come.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
final readonly class TimesAdminController
{
    private const string PATH = '/admin/api/hive/ticket-events/{id}/times';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private OccasionView $view,
        private AdminCommands $commands,
        private SiteClock $clock,
    ) {
    }

    /**
     * From `?from=` to `?until=`, days such as `2027-06-12`; from today without.
     */
    #[Route(self::PATH, name: 'hive_ticket_times', methods: ['GET'])]
    public function show(string $id, Request $request): JsonResponse
    {
        $occasion = $this->occasions->find($id) ?? throw new TicketNotFound();
        $from = $request->query->getString('from');
        $until = $request->query->getString('until');

        return $this->rows($occasion, $this->occasions->slots(
            $occasion,
            $from === '' ? $this->clock->startOf($this->clock->today()->format('Y-m-d')) : $this->clock->startOf($from),
            $until === '' ? null : $this->clock->endOf($until),
        ));
    }

    /**
     * `{from, until, weekdays, starts, ends, minutes, places, surcharge, changesOthers}`
     */
    #[Route(self::PATH, name: 'hive_ticket_times_make', methods: ['POST'])]
    public function make(string $id, Request $request): JsonResponse
    {
        return new JsonResponse([
            'added' => $this->commands->send(new MakeTimes($id, TimesInput::of($request->toArray()))),
        ]);
    }

    /**
     * `{places, surcharge, from, until}`: without the last two it stays when it is.
     */
    #[Route(self::PATH . '/{slot}', name: 'hive_ticket_time_change', methods: ['PUT'])]
    public function change(string $slot, Request $request): JsonResponse
    {
        $changed = $this->commands->write(new ChangeTime($slot, TimeInput::of($request->toArray())), TimeSlot::class);

        return $this->rows($changed->getOccasion(), [$changed]);
    }

    /**
     * `{ids}`: without those somebody has a ticket for.
     */
    #[Route(self::PATH, name: 'hive_ticket_times_remove', methods: ['DELETE'])]
    public function remove(string $id, Request $request): JsonResponse
    {
        $ids = $request->toArray()['ids'] ?? [];

        return new JsonResponse([
            'removed' => $this->commands->send(new RemoveTimes($id, array_values(array_filter(\is_array($ids) ? $ids : [], \is_string(...))))),
        ]);
    }

    /**
     * @param list<TimeSlot> $slots
     */
    private function rows(Occasion $occasion, array $slots): JsonResponse
    {
        return new JsonResponse([
            'times' => $this->view->times($occasion, $slots),
        ]);
    }
}
