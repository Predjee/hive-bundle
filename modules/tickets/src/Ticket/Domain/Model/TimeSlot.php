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
#[ORM\UniqueConstraint(name: 'hive_ticket_slots_time', columns: ['occasion_id', 'starts_at', 'ends_at'])]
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
