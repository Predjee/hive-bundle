<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Which contact sent a submission. What they did is read from the submissions and orders themselves, so it goes when those go.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_contact_links')]
#[ORM\Index(name: 'hive_crm_contact_links_contact', columns: ['contact_id'])]
final class ContactLink
{
    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private SubmissionInterface $submission,
        #[ORM\Column(name: 'contact_id', length: 64)]
        private string $contactId,
        #[ORM\Column(name: 'linked_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $linkedAt,
    ) {
    }

    public function getSubmission(): SubmissionInterface
    {
        return $this->submission;
    }

    public function getContactId(): string
    {
        return $this->contactId;
    }

    public function moveTo(string $contactId, \DateTimeImmutable $at): void
    {
        $this->contactId = $contactId;
        $this->linkedAt = $at;
    }

    public function getLinkedAt(): \DateTimeImmutable
    {
        return $this->linkedAt;
    }
}
