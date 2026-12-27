<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Domain\Repository;

/**
 * What the bundle itself keeps about contacts, over all its tables.
 *
 * @internal
 */
interface ContactTracesInterface
{
    public function rememberMade(string $contactId, \DateTimeImmutable $at): void;

    /**
     * @return list<string> contacts the bundle made before then that no submission, merge, note or consent names any more, except a consent
     *                      that was withdrawn
     */
    public function leftOver(\DateTimeImmutable $madeBefore): array;

    /**
     * Links, merges, consents, notes and that the bundle made them.
     *
     * @param list<string> $contactIds
     */
    public function erase(array $contactIds): void;
}
