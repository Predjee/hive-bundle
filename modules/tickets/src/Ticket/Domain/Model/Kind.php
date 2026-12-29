<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Ticket\Domain\Period;

/**
 * A kind of ticket: what it opens and how often, what it costs and how many there are.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_kinds')]
class Kind
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * What somebody reads who chooses, such as where it is.
     */
    #[ORM\Column(name: 'description', length: Occasion::MAX_LENGTH, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'price_minor', type: Types::BIGINT)]
    private int $priceMinor = 0;

    #[ORM\Column(name: 'places', type: Types::INTEGER, nullable: true)]
    private ?int $places = null;

    #[ORM\Column(name: 'days_valid', type: Types::SMALLINT, nullable: true)]
    private ?int $daysValid = null;

    /**
     * Comes on top of a ticket, such as two drinks.
     */
    #[ORM\Column(name: 'extra', type: Types::BOOLEAN)]
    private bool $extra = false;

    /**
     * Such an extra is not sold to who has no ticket yet.
     */
    #[ORM\Column(name: 'needs_ticket', type: Types::BOOLEAN)]
    private bool $needsTicket = false;

    #[ORM\Column(name: 'on_sale', type: Types::BOOLEAN)]
    private bool $onSale = true;

    #[ORM\Column(name: 'sale_from', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $saleFrom = null;

    #[ORM\Column(name: 'sale_until', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $saleUntil = null;

    /**
     * @var Collection<int, Access>
     */
    #[ORM\OneToMany(targetEntity: Access::class, mappedBy: 'kind', cascade: ['persist'], orphanRemoval: true)]
    private Collection $access;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Occasion::class, inversedBy: 'kinds')]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
        #[ORM\Column(name: 'name', length: Occasion::MAX_LENGTH)]
        private string $name,
        #[ORM\Column(name: 'position', type: Types::SMALLINT)]
        private int $position,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->access = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function describe(?string $description): void
    {
        $this->description = $description === null || $description === '' ? null : mb_substr($description, 0, Occasion::MAX_LENGTH);
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getPriceMinor(): int
    {
        return $this->priceMinor;
    }

    /**
     * A busy time costs more. What is free stays free, and what comes on top costs the same at any time.
     */
    public function priceAt(?TimeSlot $slot): int
    {
        return $this->priceMinor === 0 || $this->extra ? $this->priceMinor : $this->priceMinor + ($slot?->getSurchargeMinor() ?? 0);
    }

    public function getPlaces(): ?int
    {
        return $this->places;
    }

    /**
     * For how many days after it was made, null for as long as the parts it opens.
     */
    public function getDaysValid(): ?int
    {
        return $this->daysValid;
    }

    public function isExtra(): bool
    {
        return $this->extra;
    }

    public function isOnSale(): bool
    {
        return $this->onSale;
    }

    public function needsTicket(): bool
    {
        return $this->extra && $this->needsTicket;
    }

    public function getSaleFrom(): ?\DateTimeImmutable
    {
        return $this->saleFrom;
    }

    public function getSaleUntil(): ?\DateTimeImmutable
    {
        return $this->saleUntil;
    }

    /**
     * On the site and at the door.
     */
    public function isForSaleAt(\DateTimeImmutable $now): bool
    {
        return ! $this->occasion->isCalledOff() && ($this->saleFrom === null || $now >= $this->saleFrom) && ($this->saleUntil === null || $now <= $this->saleUntil);
    }

    public function sellBetween(?\DateTimeImmutable $from, ?\DateTimeImmutable $until): void
    {
        if ($from !== null && $until !== null && $from >= $until) {
            throw new \InvalidArgumentException('It ends after it starts.');
        }
        $this->saleFrom = $from;
        $this->saleUntil = $until;
    }

    public function rename(string $name, int $position): void
    {
        $this->name = $name;
        $this->position = $position;
    }

    public function sell(int $priceMinor, ?int $places, bool $onSale = true): void
    {
        $this->priceMinor = max(0, $priceMinor);
        $this->places = $places === null ? null : max(0, $places);
        $this->onSale = $onSale;
    }

    public function lastFor(?int $daysValid): void
    {
        $this->daysValid = $daysValid !== null && $daysValid > 0 ? $daysValid : null;
    }

    public function comeOnTop(bool $extra, bool $needsTicket = false): void
    {
        $this->extra = $extra;
        $this->needsTicket = $needsTicket;
    }

    /**
     * @param int|null $times null for as often as they like
     */
    public function giveAccess(Part $part, ?int $times, Period $per): void
    {
        $access = $this->accessTo($part);
        if ($access === null) {
            $this->access->add(new Access($this, $part, $times, $per));
        } else {
            $access->change($times, $per);
        }
    }

    public function giveNoAccessTo(Part $part): void
    {
        $access = $this->accessTo($part);
        if ($access !== null) {
            $this->access->removeElement($access);
        }
    }

    public function accessTo(Part $part): ?Access
    {
        return array_find($this->getAccess(), static fn (Access $access): bool => $access->getPart() === $part);
    }

    /**
     * @return list<Access>
     */
    public function getAccess(): array
    {
        return array_values($this->access->toArray());
    }

    public function isOverAt(\DateTimeImmutable $at, \DateTimeImmutable $madeAt): bool
    {
        return $this->daysValid !== null && $at->getTimestamp() > $madeAt->getTimestamp() + $this->daysValid * 86400;
    }
}
