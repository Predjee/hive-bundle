<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Two contacts are one person: what the one did shows with the other. Nothing is moved, so undoing it is taking this away.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_contact_merges')]
#[ORM\Index(name: 'hive_crm_contact_merges_into', columns: ['into_id'])]
final class ContactMerge
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'contact_id', length: 64)]
        private string $contactId,
        #[ORM\Column(name: 'into_id', length: 64)]
        private string $intoId,
        #[ORM\Column(name: 'merged_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $mergedAt,
    ) {
    }

    public function getContactId(): string
    {
        return $this->contactId;
    }

    public function getIntoId(): string
    {
        return $this->intoId;
    }

    public function getMergedAt(): \DateTimeImmutable
    {
        return $this->mergedAt;
    }
}
