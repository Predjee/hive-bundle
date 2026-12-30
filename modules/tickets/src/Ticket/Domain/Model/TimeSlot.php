<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A time people choose to come, with the places it has.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_slots')]
#[ORM\Index(name: 'hive_ticket_slots_when', columns: ['occasion_id', 'ends_at'])]
class TimeSlot
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'surcharge_minor', type: Types::BIGINT)]
    private int $surchargeMinor = 0;

    /**
     * Nobody can get a ticket for it any more. Those there are, are cancelled.
     */
    #[ORM\Column(name: 'called_off_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $calledOffAt = null;

    /**
     * Nobody can choose it any more. Who has a ticket for it comes all the same.
     */
    #[ORM\Column(name: 'closed', type: Types::BOOLEAN)]
    private bool $closed = false;

    /**
     * Somebody changed this one time, so the planning leaves it as it is.
     */
    #[ORM\Column(name: 'by_hand', type: Types::BOOLEAN)]
    private bool $byHand = false;

    /**
     * @param Part|null   $part      the only one it is for, null for the whole event
     * @param string|null $plannedAs what the planning knows it by, also after it was moved
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Occasion::class)]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
        #[ORM\Column(name: 'starts_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $startsAt,
        #[ORM\Column(name: 'ends_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $endsAt,
        #[ORM\Column(name: 'places', type: Types::INTEGER, nullable: true)]
        private ?int $places,
        #[ORM\ManyToOne(targetEntity: Part::class)]
        #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
        private ?Part $part = null,
        #[ORM\Column(name: 'planned_as', length: 40, nullable: true)]
        private ?string $plannedAs = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function getEndsAt(): \DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function overlaps(self $other): bool
    {
        return $this->startsAt < $other->endsAt && $other->startsAt < $this->endsAt;
    }

    /**
     * When the last of them have left.
     */
    public function leavesAt(): \DateTimeImmutable
    {
        $stay = $this->getRoom()->getStayMinutes();

        return $stay === null ? $this->endsAt : max($this->endsAt, $this->startsAt->modify(\sprintf('+%d minutes', $stay)));
    }

    /**
     * Where they are together with people of other times.
     */
    public function getRoom(): Occasion|Part
    {
        return $this->part ?? $this->occasion;
    }

    public function getPart(): ?Part
    {
        return $this->part;
    }

    public function getPlannedAs(): ?string
    {
        return $this->plannedAs;
    }

    public function isClosed(): bool
    {
        return $this->closed;
    }

    public function close(bool $closed = true): void
    {
        $this->closed = $closed;
    }

    public function isByHand(): bool
    {
        return $this->byHand;
    }

    public function leaveToHand(): void
    {
        $this->byHand = true;
    }

    public function isCalledOff(): bool
    {
        return $this->calledOffAt !== null;
    }

    public function callOff(\DateTimeImmutable $now): void
    {
        $this->calledOffAt ??= $now;
    }

    /**
     * Such as of a park, where people choose a day and not an hour.
     */
    public function isAllDay(): bool
    {
        return $this->endsAt->getTimestamp() - $this->startsAt->getTimestamp() >= 23 * 3600;
    }

    public function getPlaces(): ?int
    {
        return $this->places;
    }

    /**
     * What a ticket costs more at this time, such as in the holidays.
     */
    public function getSurchargeMinor(): int
    {
        return $this->surchargeMinor;
    }

    public function offer(?int $places, int $surchargeMinor = 0): void
    {
        $this->places = $places === null ? null : max(0, $places);
        $this->surchargeMinor = max(0, $surchargeMinor);
    }

    /**
     * For everybody who has a ticket for it.
     */
    public function moveTo(\DateTimeImmutable $startsAt, \DateTimeImmutable $endsAt): void
    {
        if ($startsAt >= $endsAt) {
            throw new \InvalidArgumentException('It ends after it starts.');
        }
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
    }
}
