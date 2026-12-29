<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Something everybody with a ticket has to know: it starts later, bring a coat, it is called off.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_news')]
class News
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'calls_off', type: Types::BOOLEAN)]
    private bool $callsOff = false;

    #[ORM\Column(name: 'gives_back', type: Types::BOOLEAN)]
    private bool $givesBack = false;

    /**
     * @param Kind|null     $kind only for who has this kind of ticket
     * @param TimeSlot|null $slot only for who comes at this time
     */
    public function __construct(
        #[ORM\ManyToOne(targetEntity: Occasion::class)]
        #[ORM\JoinColumn(name: 'occasion_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Occasion $occasion,
        #[ORM\Column(name: 'subject', length: Occasion::MAX_LENGTH)]
        private string $subject,
        #[ORM\Column(name: 'text', type: Types::TEXT)]
        private string $text,
        #[ORM\Column(name: 'written_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $writtenAt,
        #[ORM\ManyToOne(targetEntity: Kind::class)]
        #[ORM\JoinColumn(name: 'kind_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
        private ?Kind $kind = null,
        #[ORM\ManyToOne(targetEntity: TimeSlot::class)]
        #[ORM\JoinColumn(name: 'slot_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
        private ?TimeSlot $slot = null,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOccasion(): Occasion
    {
        return $this->occasion;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getWrittenAt(): \DateTimeImmutable
    {
        return $this->writtenAt;
    }

    public function getKind(): ?Kind
    {
        return $this->kind;
    }

    public function getSlot(): ?TimeSlot
    {
        return $this->slot;
    }

    public function callsOff(): bool
    {
        return $this->callsOff;
    }

    public function givesBack(): bool
    {
        return $this->givesBack;
    }

    /**
     * All of it, or the time it is about.
     */
    public function callOff(bool $givesBack): void
    {
        $this->callsOff = true;
        $this->givesBack = $givesBack;
        ($this->slot ?? $this->occasion)->callOff($this->writtenAt);
    }
}
