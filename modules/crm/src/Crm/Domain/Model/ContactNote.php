<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * What an editor wrote down about somebody, and when to come back to it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_contact_notes')]
#[ORM\Index(name: 'hive_crm_contact_notes_contact', columns: ['contact_id'])]
#[ORM\Index(name: 'hive_crm_contact_notes_due', columns: ['due_on', 'done_at'])]
final class ContactNote
{
    public const int MAX_LENGTH = 5000;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'due_on', type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $dueOn = null;

    #[ORM\Column(name: 'assigned_to', type: Types::INTEGER, nullable: true)]
    private ?int $assignedTo = null;

    #[ORM\Column(name: 'done_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $doneAt = null;

    public function __construct(
        #[ORM\Column(name: 'contact_id', length: 64)]
        private string $contactId,
        #[ORM\Column(name: 'text', type: Types::TEXT)]
        private string $text,
        #[ORM\Column(name: 'written_by', type: Types::INTEGER, nullable: true)]
        private ?int $writtenBy,
        #[ORM\Column(name: 'written_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $writtenAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->write($text);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getContactId(): string
    {
        return $this->contactId;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function getWrittenBy(): ?int
    {
        return $this->writtenBy;
    }

    public function getWrittenAt(): \DateTimeImmutable
    {
        return $this->writtenAt;
    }

    /**
     * The day to come back to it; null for a note that asks nothing.
     */
    public function getDueOn(): ?\DateTimeImmutable
    {
        return $this->dueOn;
    }

    /**
     * The user who comes back to it; null for whoever does.
     */
    public function getAssignedTo(): ?int
    {
        return $this->assignedTo;
    }

    public function getDoneAt(): ?\DateTimeImmutable
    {
        return $this->doneAt;
    }

    public function write(string $text): void
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > self::MAX_LENGTH) {
            throw new \InvalidArgumentException(\sprintf('A note has 1 to %d characters.', self::MAX_LENGTH));
        }
        $this->text = $text;
    }

    public function followUp(?\DateTimeImmutable $on, ?int $by = null): void
    {
        $this->dueOn = $on;
        $this->assignedTo = $on === null ? null : $by;
    }

    /**
     * Null takes it back.
     */
    public function finish(?\DateTimeImmutable $at): void
    {
        $this->doneAt = $at === null ? null : $this->doneAt ?? $at;
    }
}
