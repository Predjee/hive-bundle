<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Somebody said yes to mailings: when, and to which words. It stays after a withdrawal, as proof of both.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_mail_consents')]
#[ORM\Index(name: 'hive_crm_mail_consents_contact', columns: ['contact_id'])]
final class MailConsent
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'withdrawn_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $withdrawnAt = null;

    /**
     * @param string|null $site where it was given, for a link to the page that withdraws it
     */
    public function __construct(
        #[ORM\Column(name: 'contact_id', length: 64)]
        private string $contactId,
        #[ORM\ManyToOne(targetEntity: SubmissionInterface::class)]
        #[ORM\JoinColumn(name: 'submission_uuid', referencedColumnName: 'uuid', nullable: true, onDelete: 'SET NULL')]
        private ?SubmissionInterface $submission,
        #[ORM\Column(name: 'words', type: Types::TEXT)]
        private string $words,
        #[ORM\Column(name: 'locale', length: 15)]
        private string $locale,
        #[ORM\Column(name: 'site', length: 255, nullable: true)]
        private ?string $site,
        #[ORM\Column(name: 'given_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $givenAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getContactId(): string
    {
        return $this->contactId;
    }

    public function isOf(string $submissionUuid): bool
    {
        return $this->submission?->getUuid() === $submissionUuid;
    }

    public function getWords(): string
    {
        return $this->words;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getSite(): ?string
    {
        return $this->site;
    }

    public function getGivenAt(): \DateTimeImmutable
    {
        return $this->givenAt;
    }

    public function getWithdrawnAt(): ?\DateTimeImmutable
    {
        return $this->withdrawnAt;
    }

    public function withdraw(\DateTimeImmutable $at): void
    {
        $this->withdrawnAt ??= $at;
    }

    /**
     * The last word of the person on this one.
     */
    public function lastSaidAt(): \DateTimeImmutable
    {
        return $this->withdrawnAt ?? $this->givenAt;
    }
}
