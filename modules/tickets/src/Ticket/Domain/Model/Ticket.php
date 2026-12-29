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
use Yiggle\Hive\Ticket\Domain\EntryRule;
use Yiggle\Hive\Ticket\Domain\TicketCode;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Lets one person in.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_tickets')]
#[ORM\UniqueConstraint(name: 'hive_tickets_code', columns: ['code'])]
#[ORM\UniqueConstraint(name: 'hive_tickets_place', columns: ['submission_uuid', 'place'])]
#[ORM\Index(name: 'hive_tickets_form', columns: ['form_uuid', 'changed_at'])]
class Ticket
{
    public const int MAX_LENGTH = 190;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'code', length: 19)]
    private string $code;

    #[ORM\Column(name: 'form_uuid', length: 36)]
    private string $formUuid;

    #[ORM\Column(name: 'holder', length: self::MAX_LENGTH, nullable: true)]
    private ?string $holder = null;

    #[ORM\Column(name: 'kind', length: self::MAX_LENGTH, nullable: true)]
    private ?string $kind = null;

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
     * @param int $place which of the registration, from 1
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private SubmissionInterface $submission,
        #[ORM\Column(name: 'place', type: Types::SMALLINT)]
        private int $place,
        #[ORM\Column(name: 'changed_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $changedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->code = TicketCode::draw();
        $this->formUuid = $submission->getForm()->getUuid();
        $this->entries = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getFormUuid(): string
    {
        return $this->formUuid;
    }

    public function getSubmission(): SubmissionInterface
    {
        return $this->submission;
    }

    public function getPlace(): int
    {
        return $this->place;
    }

    public function getHolder(): ?string
    {
        return $this->holder;
    }

    public function getKind(): ?string
    {
        return $this->kind;
    }

    public function getState(): TicketState
    {
        return $this->state;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }

    /**
     * @return list<TicketEntry> the oldest first
     */
    public function getEntries(): array
    {
        return array_values($this->entries->toArray());
    }

    public function isFor(?string $holder, ?string $kind): void
    {
        $this->holder = $holder === null ? null : mb_substr($holder, 0, self::MAX_LENGTH);
        $this->kind = $kind === null ? null : mb_substr($kind, 0, self::MAX_LENGTH);
    }

    public function moveTo(TicketState $state, \DateTimeImmutable $now): void
    {
        $this->state = $state;
        $this->changedAt = $now;
    }

    /**
     * @param string $day the evening it is, also after midnight
     */
    public function comeIn(TicketTerms $terms, string $day, \DateTimeImmutable $at, ?int $by, \DateTimeImmutable $now): Admission
    {
        $slot = $terms->getRule()->slot($day, $at);
        $admission = match (true) {
            $this->state === TicketState::Cancelled => Admission::Cancelled,
            $this->state === TicketState::Blocked => Admission::Blocked,
            $this->entryOf($slot) !== null => $terms->getRule() === EntryRule::Always ? $terms->admissionAt($at) : Admission::AlreadyIn,
            default => $terms->admissionAt($at),
        };
        if ($admission === Admission::Welcome && $this->entryOf($slot) === null) {
            $this->entries->add(new TicketEntry($this, $slot, $at, $by));
            $this->changedAt = $now;
        }

        return $admission;
    }

    /**
     * Scanned by mistake.
     */
    public function takeBackLastEntry(\DateTimeImmutable $now): void
    {
        $last = array_last($this->getEntries());
        if ($last !== null) {
            $this->entries->removeElement($last);
            $this->changedAt = $now;
        }
    }

    /**
     * On how many days they came.
     */
    public function days(): int
    {
        return \count(array_unique(array_map(static fn (TicketEntry $entry): string => substr($entry->getSlot(), 0, 10), $this->getEntries())));
    }

    public function entryOf(string $slot): ?TicketEntry
    {
        return array_find($this->getEntries(), static fn (TicketEntry $entry): bool => $entry->getSlot() === $slot);
    }
}
