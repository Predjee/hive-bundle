<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Judgement;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;
use Yiggle\Hive\Ticket\Domain\TicketCode;
use Yiggle\Hive\Ticket\Domain\TicketState;
use Yiggle\Hive\Ticket\Domain\Visit;

/**
 * Lets one person in.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_tickets')]
#[ORM\UniqueConstraint(name: 'hive_tickets_code', columns: ['code'])]
#[ORM\UniqueConstraint(name: 'hive_tickets_place', columns: ['submission_uuid', 'place'])]
#[ORM\Index(name: 'hive_tickets_page', columns: ['occasion_id', 'id'])]
#[ORM\Index(name: 'hive_tickets_changed', columns: ['occasion_id', 'changed_at'])]
class Ticket
{
    public const int MAX_LENGTH = 190;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'code', length: 19)]
    private string $code;

    #[ORM\ManyToOne(targetEntity: Occasion::class)]
    #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private Occasion $occasion;

    /**
     * @var Collection<int, Kind>
     */
    #[ORM\ManyToMany(targetEntity: Kind::class)]
    #[ORM\JoinTable(name: 'hive_ticket_has_kind')]
    #[ORM\JoinColumn(name: 'ticket_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'kind_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\OrderBy([
        'position' => 'ASC',
    ])]
    private Collection $kinds;

    #[ORM\ManyToOne(targetEntity: TimeSlot::class)]
    #[ORM\JoinColumn(name: 'slot_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?TimeSlot $slot;

    /**
     * With what it was for. A correction of the registration does not bring it back.
     */
    #[ORM\ManyToOne(targetEntity: News::class)]
    #[ORM\JoinColumn(name: 'called_off_by', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?News $calledOffBy = null;

    #[ORM\Column(name: 'made_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $madeAt;

    #[ORM\Column(name: 'holder', length: self::MAX_LENGTH, nullable: true)]
    private ?string $holder;

    /**
     * What it is, in words: the kinds, and what else was chosen for this person.
     */
    #[ORM\Column(name: 'label', length: self::MAX_LENGTH, nullable: true)]
    private ?string $label;

    /**
     * What its kinds cost when it was made, before a discount.
     */
    #[ORM\Column(name: 'worth_minor', type: Types::BIGINT)]
    private int $worthMinor;

    #[ORM\Column(name: 'state', length: 10, enumType: TicketState::class)]
    private TicketState $state = TicketState::Valid;

    /**
     * @var Collection<int, TicketEntry>
     */
    #[ORM\OneToMany(targetEntity: TicketEntry::class, mappedBy: 'ticket', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'at' => 'ASC',
    ])]
    private Collection $entries;

    /**
     * @param int $place which of the registration or the sale, from 1
     */
    private function __construct(
        #[ORM\ManyToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: true, onDelete: 'CASCADE')]
        private ?SubmissionInterface $submission,
        #[ORM\ManyToOne(targetEntity: DoorSale::class)]
        #[ORM\JoinColumn(name: 'sale_id', referencedColumnName: 'id', nullable: true, onDelete: 'CASCADE')]
        private ?DoorSale $sale,
        #[ORM\Column(name: 'place', type: Types::SMALLINT)]
        private int $place,
        PlannedTicket $planned,
        #[ORM\Column(name: 'changed_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $changedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->code = TicketCode::draw();
        $this->madeAt = $changedAt;
        $this->entries = new ArrayCollection();
        $this->kinds = new ArrayCollection();
        $this->follow($planned);
    }

    public static function ofRegistration(SubmissionInterface $submission, int $place, PlannedTicket $planned, \DateTimeImmutable $now): self
    {
        return new self($submission, null, $place, $planned, $now);
    }

    public static function soldAtTheDoor(DoorSale $sale, int $place, PlannedTicket $planned): self
    {
        return new self(null, $sale, $place, $planned, $sale->getSoldAt());
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    /**
     * Null when it was sold at the door.
     */
    public function getSubmission(): ?SubmissionInterface
    {
        return $this->submission;
    }

    public function getSale(): ?DoorSale
    {
        return $this->sale;
    }

    public function getSlot(): ?TimeSlot
    {
        return $this->slot;
    }

    public function getMadeAt(): \DateTimeImmutable
    {
        return $this->madeAt;
    }

    /**
     * @return list<Kind>
     */
    public function getKinds(): array
    {
        return array_values($this->kinds->toArray());
    }

    public function getPlace(): int
    {
        return $this->place;
    }

    public function getHolder(): ?string
    {
        return $this->holder;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function getWorthMinor(): int
    {
        return $this->worthMinor;
    }

    public function getState(): TicketState
    {
        return $this->state;
    }

    /**
     * @return list<TicketEntry> the oldest first
     */
    public function getEntries(): array
    {
        return array_values($this->entries->toArray());
    }

    /**
     * As it was registered, also after a correction. The code stays, and so does what it cost when only a name changed.
     */
    public function follow(PlannedTicket $planned): void
    {
        $isSame = isset($this->slot) && $this->slot === $planned->slot && $this->getKinds() === $planned->kinds;
        $this->occasion = $planned->occasion;
        $this->slot = $planned->slot;
        $this->holder = $planned->holder === null ? null : mb_substr($planned->holder, 0, self::MAX_LENGTH);
        $this->label = $planned->label === null ? null : mb_substr($planned->label, 0, self::MAX_LENGTH);
        if ($this->getKinds() !== $planned->kinds) {
            $this->kinds->clear();
            array_map($this->kinds->add(...), $planned->kinds);
        }
        $this->worthMinor = $isSame ? $this->worthMinor : $planned->worthMinor();
    }

    public function forgetWhose(): void
    {
        $this->holder = null;
        $this->label = null;
    }

    public function getCalledOffBy(): ?News
    {
        return $this->calledOffBy;
    }

    public function moveTo(TicketState $state, \DateTimeImmutable $now): void
    {
        $this->state = $state;
        $this->changedAt = $now;
    }

    public function show(Part $part, Visit $visit, \DateTimeImmutable $now): Admission
    {
        if (array_any($this->getEntries(), static fn (TicketEntry $entry): bool => $entry->isOf($visit))) {
            return $visit->out ? Admission::Goodbye : Admission::Welcome;
        }
        $judgement = $visit->out ? Judgement::ofWhoGoes($this, $part, $visit) : Judgement::of($this, $part, $visit);
        $entry = $judgement->entry ?? ($judgement->turn === null ? null : $this->enter($part, $visit, $judgement->turn));
        if ($entry !== null) {
            $visit->out ? $entry->goOut($visit) : $entry->comeBack($visit);
            $this->changedAt = $now;
        }

        return $judgement->admission;
    }

    private function enter(Part $part, Visit $visit, string $turn): TicketEntry
    {
        $entry = new TicketEntry($this, $part, $visit, $turn);
        $this->entries->add($entry);

        return $entry;
    }

    /**
     * Scanned by mistake.
     */
    public function takeBackLast(Part $part, \DateTimeImmutable $now): void
    {
        $last = array_last(array_filter($this->getEntries(), static fn (TicketEntry $entry): bool => $entry->getPart() === $part));
        if ($last !== null) {
            $last->getLeftAt() === null ? $this->entries->removeElement($last) : $last->stay();
            $this->changedAt = $now;
        }
    }
}
