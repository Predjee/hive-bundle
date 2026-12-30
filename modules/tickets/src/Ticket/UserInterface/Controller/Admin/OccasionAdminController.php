<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\RemoveOccasion;
use Yiggle\Hive\Ticket\Application\Admin\Message\SaveOccasion;
use Yiggle\Hive\Ticket\Application\Admin\OccasionInput;
use Yiggle\Hive\Ticket\Application\Admin\OccasionView;
use Yiggle\Hive\Ticket\Application\Admin\TicketAdminKeys;
use Yiggle\Hive\Ticket\Application\Admin\TicketProductsInterface;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * An event: its parts, its kinds of tickets and what each opens.
 *
 * @internal
 */
#[AsController]
final readonly class OccasionAdminController
{
    private const string PATH = '/admin/api/hive/ticket-events';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private OccasionView $view,
        private AdminCommands $commands,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.currency')]
        private string $currency,
        private ?TicketProductsInterface $products = null,
    ) {
    }

    /**
     * What a new one has to know.
     */
    #[Route(self::PATH . '/new', name: 'hive_ticket_event_new', methods: ['GET'], priority: 1)]
    #[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
    public function start(): JsonResponse
    {
        return new JsonResponse([
            'currency' => Currency::of($this->currency)->code,
            'hasShop' => $this->products !== null,
            'clock' => $this->clock->write($this->clock->now()),
        ]);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_ticket_event', methods: ['GET'])]
    #[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
    public function show(string $id): JsonResponse
    {
        return new JsonResponse($this->view->of($this->occasions->find($id) ?? throw new TicketNotFound()));
    }

    #[Route(self::PATH, name: 'hive_ticket_event_add', methods: ['POST'])]
    #[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
    public function add(Request $request): JsonResponse
    {
        return new JsonResponse($this->save(null, $request), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_ticket_event_change', methods: ['PUT'])]
    #[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::EDIT)]
    public function change(string $id, Request $request): JsonResponse
    {
        return new JsonResponse($this->save($id, $request));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_ticket_event_remove', methods: ['DELETE'])]
    #[RequiresPermission(TicketAdminKeys::EVENTS_CONTEXT, PermissionTypes::DELETE)]
    public function remove(string $id): JsonResponse
    {
        $this->commands->send(new RemoveOccasion($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private function save(?string $id, Request $request): array
    {
        $data = $request->toArray();

        return $this->view->of($this->commands->write(new SaveOccasion($id, OccasionInput::of($data), OccasionInput::text($data, 'copyOf')), Occasion::class));
    }
}
