<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\Form;

/**
 * One daily summary of a form, also a run that found nothing to send. The unique key keeps it to one per form and day;
 * a claim without `sentAt` is a run in progress, or one a crashed worker left. The next summary starts at `claimedAt`.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_sent_digests')]
#[ORM\UniqueConstraint(name: 'hive_sent_digest_unique', columns: ['form_uuid', 'digest_date'])]
final class SentDigest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'sent_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Form::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Form $form,
        #[ORM\Column(name: 'digest_date', type: 'date_immutable')]
        private \DateTimeImmutable $digestDate,
        #[ORM\Column(name: 'claimed_at', type: 'datetime_immutable')]
        private \DateTimeImmutable $claimedAt,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getForm(): Form
    {
        return $this->form;
    }

    public function getDigestDate(): \DateTimeImmutable
    {
        return $this->digestDate;
    }

    public function getClaimedAt(): \DateTimeImmutable
    {
        return $this->claimedAt;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }
}
