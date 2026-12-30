<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * What there are tickets for: a concert, a festival, a season at the pool.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_occasions')]
class Occasion
{
    use HasCrowd;

    public const int MAX_LENGTH = 190;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * Where it is, on every ticket.
     */
    #[ORM\Column(name: 'place', length: self::MAX_LENGTH, nullable: true)]
    private ?string $place = null;

    /**
     * How many days ahead a time can be chosen, null for as far as there are times.
     */
    #[ORM\Column(name: 'days_ahead', type: Types::SMALLINT, nullable: true)]
    private ?int $daysAhead = null;

    /**
     * Until how many hours before their time people can choose another one themselves, null when they cannot.
     */
    #[ORM\Column(name: 'change_hours', type: Types::SMALLINT, nullable: true)]
    private ?int $changeHours = null;

    /**
     * Nobody can get a ticket for it any more. Those there are, are cancelled.
     */
    #[ORM\Column(name: 'called_off_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $calledOffAt = null;

    /**
     * @var Collection<int, Part>
     */
    #[ORM\OneToMany(targetEntity: Part::class, mappedBy: 'occasion', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'position' => 'ASC',
    ])]
    private Collection $parts;

    /**
     * @var Collection<int, Kind>
     */
    #[ORM\OneToMany(targetEntity: Kind::class, mappedBy: 'occasion', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'position' => 'ASC',
    ])]
    private Collection $kinds;

    public function __construct(
        #[ORM\Column(name: 'title', length: self::MAX_LENGTH)]
        private string $title,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->parts = new ArrayCollection();
        $this->kinds = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function rename(string $title): void
    {
        $this->title = $title;
    }

    public function getPlace(): ?string
    {
        return $this->place;
    }

    public function happenAt(?string $place): void
    {
        $this->place = $place === null || $place === '' ? null : mb_substr($place, 0, self::MAX_LENGTH);
    }

    public function isCalledOff(): bool
    {
        return $this->calledOffAt !== null;
    }

    public function callOff(\DateTimeImmutable $now): void
    {
        $this->calledOffAt ??= $now;
    }

    public function getDaysAhead(): ?int
    {
        return $this->daysAhead;
    }

    public function getChangeHours(): ?int
    {
        return $this->changeHours;
    }

    public function offerTimes(?int $daysAhead, ?int $changeHours = null): void
    {
        $this->daysAhead = $daysAhead;
        $this->changeHours = $changeHours;
    }

    /**
     * @return list<Part>
     */
    public function getParts(): array
    {
        return array_values($this->parts->toArray());
    }

    public function part(string $id): ?Part
    {
        return array_find($this->getParts(), static fn (Part $part): bool => $part->getId() === $id);
    }

    public function addPart(string $name): Part
    {
        $part = new Part($this, $name, \count($this->parts));
        $this->parts->add($part);

        return $part;
    }

    public function removePart(Part $part): void
    {
        foreach ($this->kinds as $kind) {
            $kind->giveNoAccessTo($part);
        }
        $this->parts->removeElement($part);
    }

    /**
     * @return list<Kind>
     */
    public function getKinds(): array
    {
        return array_values($this->kinds->toArray());
    }

    public function kind(string $id): ?Kind
    {
        return array_find($this->getKinds(), static fn (Kind $kind): bool => $kind->getId() === $id);
    }

    public function addKind(string $name): Kind
    {
        $kind = new Kind($this, $name, \count($this->kinds));
        $this->kinds->add($kind);

        return $kind;
    }

    public function removeKind(Kind $kind): void
    {
        $this->kinds->removeElement($kind);
    }

    public function usesTimes(): bool
    {
        return array_any($this->getParts(), static fn (Part $part): bool => $part->isAtChosenTime());
    }

    /**
     * People choose one time for the event itself.
     */
    public function hasSharedTimes(): bool
    {
        return array_any($this->getParts(), static fn (Part $part): bool => $part->isAtChosenTime() && ! $part->hasOwnTimes());
    }

    /**
     * @return list<Part|null> what times are planned for: null is the event itself
     */
    public function plannedFor(): array
    {
        return [...($this->hasSharedTimes() ? [null] : []), ...array_values(array_filter($this->getParts(), static fn (Part $part): bool => $part->hasOwnTimes()))];
    }

    /**
     * Every part of it is over.
     */
    public function isOverAt(\DateTimeImmutable $now): bool
    {
        return $this->getParts() !== [] && array_all($this->getParts(), static fn (Part $part): bool => $part->getUntil() !== null && $part->getUntil() < $now);
    }

    /**
     * Whether times count together, here or in a part with times of its own.
     */
    public function limitsCrowds(): bool
    {
        return array_any($this->plannedFor(), fn (?Part $part): bool => ($part ?? $this)->getMostInside() !== null);
    }
}
