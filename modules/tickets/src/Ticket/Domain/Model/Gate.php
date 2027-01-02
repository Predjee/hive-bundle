<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A door people come in through, and what the phones there may do. Who has its link can connect one.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_gates')]
class Gate
{
    public const int MAX_LENGTH = 80;

    public const int OPENS_LENGTH = 160;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * Another round makes another link, and the one before opens nothing any more.
     */
    #[ORM\Column(name: 'round', type: Types::INTEGER)]
    private int $round = 1;

    /**
     * What is checked there, or null when whoever scans chooses it.
     */
    #[ORM\ManyToOne(targetEntity: Part::class)]
    #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?Part $part = null;

    #[ORM\Column(name: 'may_sell', type: Types::BOOLEAN)]
    private bool $sells = false;

    #[ORM\Column(name: 'may_block', type: Types::BOOLEAN)]
    private bool $blocks = false;

    /**
     * A gate that opens when a phone here lets somebody in, as `make:gate`; null when people just walk in.
     */
    #[ORM\Column(name: 'opens', length: self::OPENS_LENGTH, nullable: true)]
    private ?string $opens = null;

    /**
     * @var Collection<int, GatePhone>
     */
    #[ORM\OneToMany(targetEntity: GatePhone::class, mappedBy: 'gate', orphanRemoval: true)]
    #[ORM\OrderBy([
        'connectedAt' => 'ASC',
    ])]
    private Collection $phones;

    /**
     * @var Collection<int, GateMachine>
     */
    #[ORM\ManyToMany(targetEntity: GateMachine::class)]
    #[ORM\JoinTable(name: 'hive_ticket_gate_has_machine')]
    #[ORM\JoinColumn(name: 'gate_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'machine_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $machines;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Occasion::class)]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
        #[ORM\Column(name: 'name', length: self::MAX_LENGTH)]
        private string $name,
        #[ORM\Column(name: 'works_until', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $until,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->phones = new ArrayCollection();
        $this->machines = new ArrayCollection();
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

    public function getUntil(): \DateTimeImmutable
    {
        return $this->until;
    }

    public function getRound(): int
    {
        return $this->round;
    }

    public function getPart(): ?Part
    {
        return $this->part;
    }

    public function sells(): bool
    {
        return $this->sells;
    }

    public function blocks(): bool
    {
        return $this->blocks;
    }

    /**
     * @return list<GatePhone> the first one first
     */
    public function getPhones(): array
    {
        return array_values($this->phones->toArray());
    }

    public function disconnect(string $phoneId): void
    {
        $phone = $this->phones->findFirst(static fn (int $place, GatePhone $phone): bool => $phone->getId() === $phoneId);
        if ($phone !== null) {
            $this->phones->removeElement($phone);
        }
    }

    /**
     * @return list<GateMachine>
     */
    public function getMachines(): array
    {
        return array_values($this->machines->toArray());
    }

    /**
     * @param list<GateMachine> $machines all that open here; those left out stop
     */
    public function openWith(array $machines): void
    {
        $this->machines->clear();
        array_map($this->machines->add(...), $machines);
    }

    public function change(string $name, \DateTimeImmutable $until, ?Part $part): void
    {
        $this->name = $name;
        $this->until = $until;
        $this->part = $part;
    }

    public function allow(bool $sells, bool $blocks): void
    {
        $this->sells = $sells;
        $this->blocks = $blocks;
    }

    public function getOpens(): ?string
    {
        return $this->opens;
    }

    public function openFor(?string $gate): void
    {
        $this->opens = $gate;
    }

    public function renewLink(): void
    {
        ++$this->round;
    }

    public function worksAt(\DateTimeImmutable $now): bool
    {
        return $now < $this->until;
    }

    /**
     * What is checked when nobody is there to choose; null when that has to be said first.
     */
    public function onlyPart(): ?Part
    {
        $parts = $this->occasion->getParts();

        return $this->part ?? (\count($parts) === 1 ? $parts[0] : null);
    }

    /**
     * Whether something is checked here.
     */
    public function checks(Part $part): bool
    {
        return $part->getOccasion() === $this->occasion && ($this->part === null || $this->part === $part);
    }
}
