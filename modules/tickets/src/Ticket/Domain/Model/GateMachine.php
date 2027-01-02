<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A turnstile or another gate that opens by itself. It hangs there for years while events come and go, so it belongs to the site and is
 * put to work at the doors of events. Only a hash of its key is kept.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_machines')]
#[ORM\UniqueConstraint(name: 'hive_ticket_machines_key', columns: ['key_hash'])]
class GateMachine
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * Null when it never asked anything.
     */
    #[ORM\Column(name: 'seen_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $seenAt = null;

    public function __construct(
        #[ORM\Column(name: 'name', length: Gate::MAX_LENGTH)]
        private string $name,
        #[ORM\Column(name: 'key_hash', length: 64)]
        private string $keyHash,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getKeyHash(): string
    {
        return $this->keyHash;
    }

    public function getSeenAt(): ?\DateTimeImmutable
    {
        return $this->seenAt;
    }

    public function isSeen(\DateTimeImmutable $now): void
    {
        $this->seenAt = $now;
    }
}
