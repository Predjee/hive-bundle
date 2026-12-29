<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Somebody came in.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_entries')]
#[ORM\UniqueConstraint(name: 'hive_ticket_entries_slot', columns: ['ticket_id', 'slot'])]
class TicketEntry
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Ticket::class, inversedBy: 'entries')]
        #[ORM\JoinColumn(name: 'ticket_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Ticket $ticket,
        #[ORM\Column(name: 'slot', length: 20)]
        private string $slot,
        #[ORM\Column(name: 'came_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $at,
        #[ORM\Column(name: 'let_in_by', type: Types::INTEGER, nullable: true)]
        private ?int $by,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTicket(): Ticket
    {
        return $this->ticket;
    }

    public function getSlot(): string
    {
        return $this->slot;
    }

    public function getAt(): \DateTimeImmutable
    {
        return $this->at;
    }

    /**
     * The user who stood at the door.
     */
    public function getBy(): ?int
    {
        return $this->by;
    }
}
