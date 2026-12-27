<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * What opens an account: a link in a mail, once and shortly, or the cookie of a browser that used one. Stored as a hash, so the table
 * opens nothing.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_account_keys')]
#[ORM\Index(name: 'hive_account_keys_expires', columns: ['expires_at'])]
final class AccountKey
{
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'hash', length: 64)]
        private string $hash,
        #[ORM\Column(name: 'kind', length: 10, enumType: AccountKeyKind::class)]
        private AccountKeyKind $kind,
        #[ORM\Column(name: 'contact_id', length: 64)]
        private string $contactId,
        #[ORM\Column(name: 'expires_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $expiresAt,
    ) {
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getContactId(): string
    {
        return $this->contactId;
    }

    public function opens(AccountKeyKind $kind, \DateTimeImmutable $now): bool
    {
        return $this->kind === $kind && $this->expiresAt > $now;
    }
}
