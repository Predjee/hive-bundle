<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ticket\Domain\Leaving;
use Yiggle\Hive\Ticket\Domain\Visit;

/**
 * Somebody came in.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_entries')]
#[ORM\UniqueConstraint(name: 'hive_ticket_entries_turn', columns: ['ticket_id', 'part_id', 'turn'])]
class TicketEntry
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'day', length: 10)]
    private string $day;

    #[ORM\Column(name: 'came_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $at;

    #[ORM\Column(name: 'let_in_by', length: Gate::MAX_LENGTH, nullable: true)]
    private ?string $by;

    #[ORM\Column(name: 'left_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $leftAt = null;

    /**
     * The last time they went out or came back, as a phone may send it twice.
     */
    #[ORM\Column(name: 'moved_by', length: 36, nullable: true)]
    private ?string $movedBy = null;

    /**
     * @param string $turn which of the times the ticket is good for
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Ticket::class, inversedBy: 'entries')]
        #[ORM\JoinColumn(name: 'ticket_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Ticket $ticket,
        #[ORM\ManyToOne(targetEntity: Part::class)]
        #[ORM\JoinColumn(name: 'part_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Part $part,
        Visit $visit,
        #[ORM\Column(name: 'turn', length: 50)]
        private string $turn,
    ) {
        $this->id = $visit->id;
        $this->day = $visit->day;
        $this->at = $visit->at;
        $this->by = $visit->by;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTicket(): Ticket
    {
        return $this->ticket;
    }

    public function getPart(): Part
    {
        return $this->part;
    }

    public function getTurn(): string
    {
        return $this->turn;
    }

    /**
     * The evening it was, also after midnight.
     */
    public function getDay(): string
    {
        return $this->day;
    }

    public function getAt(): \DateTimeImmutable
    {
        return $this->at;
    }

    /**
     * Who stood at the door, as they called themselves.
     */
    public function getBy(): ?string
    {
        return $this->by;
    }

    /**
     * Null while they are in, or when nobody looks who goes.
     */
    public function getLeftAt(): ?\DateTimeImmutable
    {
        return $this->leftAt;
    }

    public function getMovedBy(): ?string
    {
        return $this->movedBy;
    }

    public function isAt(Part $part, string $day): bool
    {
        return $this->part === $part && $this->day === $day;
    }

    public function isOf(Visit $visit): bool
    {
        return $visit->id === $this->id || $visit->id === $this->movedBy;
    }

    /**
     * On how many days somebody came.
     *
     * @param list<self> $entries
     */
    public static function days(array $entries): int
    {
        return \count(self::daysOf($entries));
    }

    /**
     * @param list<self> $entries
     *
     * @return list<string> such as `2027-05-18`
     */
    public static function daysOf(array $entries): array
    {
        return array_values(array_unique(array_map(static fn (self $entry): string => $entry->day, array_filter($entries, static fn (self $entry): bool => $entry->counts()))));
    }

    private function counts(): bool
    {
        // Who did not finish did not walk that day.
        return $this->part->getLeaving() !== Leaving::Finish || $this->leftAt !== null;
    }

    /**
     * Out, or in again.
     */
    public function follow(Visit $visit): void
    {
        $this->leftAt = $visit->out ? $visit->at : null;
        $this->movedBy = $visit->id;
    }

    /**
     * Going out was a mistake: they are still in.
     */
    public function stay(): void
    {
        $this->leftAt = null;
    }
}
