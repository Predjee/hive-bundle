<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Application\Gate\GateDays;
use Yiggle\Hive\Ticket\Application\Gate\GateLinkInterface;
use Yiggle\Hive\Ticket\Application\TicketPicture;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\GateMachine;
use Yiggle\Hive\Ticket\Domain\Model\GatePhone;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;

/**
 * The doors of an event, for the admin.
 *
 * @internal
 */
final readonly class GateView
{
    public function __construct(
        private GateRepositoryInterface $gates,
        private GateLinkInterface $link,
        private TicketPicture $picture,
        private GateDays $days,
        private EventDay $day,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string $site where the doors are opened, such as `https://example.com`
     *
     * @return array<string, mixed>
     */
    public function of(Occasion $occasion, string $site, string $locale): array
    {
        return [
            'title' => $occasion->getTitle(),
            'lastDay' => $this->days->lastOf($occasion),
            'parts' => array_map(static fn (Part $part): array => [
                'id' => $part->getId(),
                'name' => $part->getName(),
            ], $occasion->getParts()),
            'accessUrl' => $site . '/_hive/access',
            'machines' => array_map(static fn (GateMachine $machine): array => [
                'id' => $machine->getId(),
                'name' => $machine->getName(),
                'seenAt' => $machine->getSeenAt()?->format(\DATE_ATOM),
            ], $this->gates->machines()),
            'doors' => array_map(fn (Gate $gate): array => $this->door($gate, $this->link->of($gate, $site, $locale)), $this->gates->ofOccasion($occasion)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function door(Gate $gate, string $link): array
    {
        return [
            'id' => $gate->getId(),
            'name' => $gate->getName(),
            'part' => $gate->getPart()?->getId(),
            // The last day it is evening; it ends in the early morning after it.
            'until' => $this->day->of($gate->getUntil()->modify('-1 minute')),
            'over' => ! $gate->worksAt($this->clock->now()),
            'sells' => $gate->sells(),
            'blocks' => $gate->blocks(),
            'link' => $link,
            'picture' => 'data:image/svg+xml;base64,' . base64_encode($this->picture->svg($link)),
            'opensAlone' => $gate->onlyPart() !== null,
            'machines' => array_map(static fn (GateMachine $machine): string => $machine->getId(), $gate->getMachines()),
            'phones' => array_map(static fn (GatePhone $phone): array => [
                'id' => $phone->getId(),
                'name' => $phone->getName(),
                'connectedAt' => $phone->getConnectedAt()->format(\DATE_ATOM),
                'seenAt' => $phone->getSeenAt()->format(\DATE_ATOM),
            ], $gate->getPhones()),
        ];
    }
}
