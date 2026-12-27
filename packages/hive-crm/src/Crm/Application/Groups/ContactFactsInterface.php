<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Groups;

/**
 * What contacts did, over all submissions. Contacts that are one person each keep their own rows here.
 *
 * @internal
 */
interface ContactFactsInterface
{
    /**
     * @param list<string>|null $among
     *
     * @return list<string> everybody who ever sent something
     */
    public function everybody(?array $among): array;

    /**
     * @param list<string> $formUuids
     * @param list<string>|null $among
     *
     * @return list<string>
     */
    public function whoSent(array $formUuids, ?array $among): array;

    /**
     * @param list<string>|null $among
     *
     * @return list<string> who sent or bought anything from then on
     */
    public function whoWasHereSince(\DateTimeImmutable $since, ?array $among): array;

    /**
     * Paid orders, those of which a part was paid back included.
     *
     * @param list<string>|null $itemReferences null for anything
     * @param list<string>|null $among
     *
     * @return list<array{contact: string, currency: string, minor: int}> one row per contact and currency, of whole orders
     */
    public function whatWasBought(?\DateTimeImmutable $since, ?array $itemReferences, ?array $among): array;
}
