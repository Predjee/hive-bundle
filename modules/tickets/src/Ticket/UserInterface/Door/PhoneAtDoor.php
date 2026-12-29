<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\UserInterface\Door;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Yiggle\Hive\Shared\UserInterface\Http\SameSite;
use Yiggle\Hive\Ticket\Application\Gate\GatePhones;
use Yiggle\Hive\Ticket\Application\TicketNotFound;
use Yiggle\Hive\Ticket\Domain\Model\GatePhone;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Repository\TicketRepositoryInterface;

/**
 * Which phone asks, and only about its own door.
 *
 * @internal
 */
final readonly class PhoneAtDoor
{
    public function __construct(
        private GatePhones $phones,
        private TicketRepositoryInterface $tickets,
    ) {
    }

    public function of(Request $request): GatePhone
    {
        SameSite::require($request);

        return $this->phones->find($request->attributes->getString('gate'), PhoneCookie::of($request, $request->attributes->getString('gate'))) ?? throw new UnauthorizedHttpException('Door');
    }

    public function thatSells(Request $request): GatePhone
    {
        $phone = $this->of($request);

        return $phone->getGate()->sells() ? $phone : throw new AccessDeniedHttpException();
    }

    public function thatBlocks(Request $request): GatePhone
    {
        $phone = $this->of($request);

        return $phone->getGate()->blocks() ? $phone : throw new AccessDeniedHttpException();
    }

    /**
     * A ticket of the event this phone is for.
     */
    public function ticket(GatePhone $phone, string $id): Ticket
    {
        $ticket = $this->tickets->find($id);

        return $ticket?->getOccasion() === $phone->getGate()->getOccasion() ? $ticket : throw new TicketNotFound();
    }
}
