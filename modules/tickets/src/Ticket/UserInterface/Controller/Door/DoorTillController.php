<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Controller\Door;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Ticket\Application\Admin\Message\SellAtDoor;
use Yiggle\Hive\Ticket\Application\Admin\Message\TakeBackSale;
use Yiggle\Hive\Ticket\Application\Door\TillView;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Repository\DoorSaleRepositoryInterface;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorRoute;
use Yiggle\Hive\Ticket\UserInterface\Door\DoorTillAnswer;
use Yiggle\Hive\Ticket\UserInterface\Door\PhoneAtDoor;

/**
 * Selling at the door.
 *
 * @internal
 */
#[AsController]
final readonly class DoorTillController
{
    public function __construct(
        private PhoneAtDoor $phone,
        private TillView $view,
        private DoorSaleRepositoryInterface $sales,
        private AdminCommands $commands,
        private DoorTillAnswer $answer,
    ) {
    }

    #[Route(DoorRoute::PATH . '/sales', name: 'hive_door_till', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['GET'])]
    public function show(Request $request): JsonResponse
    {
        return new JsonResponse($this->view->of($this->phone->thatSells($request)->getGate()->getOccasion()));
    }

    /**
     * `{kind, times, quantity, paidWith}`: `times` has one id for the event and one for each part with times of its own
     */
    #[Route(DoorRoute::PATH . '/sales', name: 'hive_door_sell', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['POST'])]
    public function sell(Request $request): JsonResponse
    {
        $phone = $this->phone->thatSells($request);
        $data = $request->getPayload();
        /** @var non-empty-list<Ticket> $tickets */
        $tickets = $this->commands->send(new SellAtDoor($phone->getGate()->getOccasion()->getId(), $data->getString('kind'), array_values(array_filter($data->all('times'), \is_string(...))), $data->getInt('quantity', 1), $data->getEnum('paidWith', PaidWith::class, PaidWith::Cash), $phone->getName()));

        return new JsonResponse($this->answer->of($tickets, $request), Response::HTTP_CREATED);
    }

    #[Route(DoorRoute::PATH . '/sales/{sale}', name: 'hive_door_sale_take_back', requirements: DoorRoute::REQUIREMENTS, defaults: DoorRoute::DEFAULTS, methods: ['DELETE'])]
    public function takeBack(string $sale, Request $request): JsonResponse
    {
        $occasion = $this->phone->thatSells($request)->getGate()->getOccasion();
        $this->commands->send(new TakeBackSale($this->sales->find($sale)?->getOccasion() === $occasion ? $sale : throw new TicketNotFound()));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
