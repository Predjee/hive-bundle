<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\CrowdInput;
use Yiggle\Hive\Ticket\Application\Admin\Message\SavePlan;
use Yiggle\Hive\Ticket\Application\Admin\PlanView;
use Yiggle\Hive\Ticket\Application\Admin\RuleInput;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * When people can come. With `?part=` that of a part with times of its own.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
final readonly class PlanAdminController
{
    private const string PATH = '/admin/api/hive/ticket-events/{id}/plan';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private PlanView $view,
        private AdminCommands $commands,
    ) {
    }

    #[Route(self::PATH, name: 'hive_ticket_plan', methods: ['GET'])]
    public function show(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->plan($id, $request));
    }

    /**
     * `{rules, crowd}`; `crowd` is `{most, stay}` and can be left out. A rule is `{id, name, usual, from, until, hours}`; an hour is `{weekday, starts, ends, minutes, places, surcharge}`
     */
    #[Route(self::PATH, name: 'hive_ticket_plan_save', methods: ['PUT'])]
    public function save(string $id, Request $request): JsonResponse
    {
        $data = $request->toArray();
        $added = $this->commands->send(new SavePlan($id, $request->query->getString('part') ?: null, RuleInput::all($data), CrowdInput::of($data)));

        return new JsonResponse([
            'added' => $added,
            ...$this->plan($id, $request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function plan(string $id, Request $request): array
    {
        $occasion = $this->occasions->find($id) ?? throw new TicketNotFound();
        $part = $request->query->getString('part');

        return $this->view->of($occasion, $part === '' ? null : $occasion->part($part) ?? throw new TicketNotFound());
    }
}
