<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A phone that scans at a door. It proves who it is with a token of which only a hash is kept.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_gate_phones')]
#[ORM\UniqueConstraint(name: 'hive_ticket_gate_phones_token', columns: ['token_hash'])]
class GatePhone
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'seen_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $seenAt;

    /**
     * @param string $name of who holds it, as they wrote it
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Gate::class, inversedBy: 'phones')]
        #[ORM\JoinColumn(name: 'gate_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Gate $gate,
        #[ORM\Column(name: 'name', length: Gate::MAX_LENGTH)]
        private string $name,
        #[ORM\Column(name: 'token_hash', length: 64)]
        private string $tokenHash,
        #[ORM\Column(name: 'connected_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $connectedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->seenAt = $connectedAt;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getGate(): Gate
    {
        return $this->gate;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getConnectedAt(): \DateTimeImmutable
    {
        return $this->connectedAt;
    }

    public function getSeenAt(): \DateTimeImmutable
    {
        return $this->seenAt;
    }

    public function isSeen(\DateTimeImmutable $now): void
    {
        $this->seenAt = $now;
    }
}
