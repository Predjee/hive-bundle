<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A contact the bundle made itself, so it may also remove it once nothing is left of it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_crm_made_contacts')]
final class MadeContact
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'contact_id', length: 64)]
        private string $contactId,
        #[ORM\Column(name: 'made_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $madeAt,
    ) {
    }

    public function getContactId(): string
    {
        return $this->contactId;
    }

    public function getMadeAt(): \DateTimeImmutable
    {
        return $this->madeAt;
    }
}
