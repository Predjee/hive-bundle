<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Mail;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * One mail the bundle handed to the mailer, kept a day to count against a hosting limit.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_mail_volume')]
#[ORM\Index(name: 'hive_mail_volume_sent_at', columns: ['sent_at'])]
final class OutgoingMail
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'sent_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $sentAt,
        #[ORM\Column(type: Types::INTEGER)]
        private int $recipients,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSentAt(): \DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function getRecipients(): int
    {
        return $this->recipients;
    }
}
