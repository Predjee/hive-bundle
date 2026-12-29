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

    #[ORM\Column(name: 'on_sale', type: Types::BOOLEAN)]
    private bool $onSale = true;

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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getPriceMinor(): int
    {
        return $this->priceMinor;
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

    public function comeOnTop(bool $extra): void
    {
        $this->extra = $extra;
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
