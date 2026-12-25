<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

use Yiggle\Hive\Crm\Domain\Model\MailConsent;

/**
 * @internal
 */
interface MailConsentRepositoryInterface
{
    public function find(string $id): ?MailConsent;

    /**
     * @param list<string> $contactIds of one person
     *
     * @return list<MailConsent> what they said last first
     */
    public function ofContacts(array $contactIds): array;

    /**
     * Saves these and everything that changed.
     */
    public function save(MailConsent ...$consents): void;
}
