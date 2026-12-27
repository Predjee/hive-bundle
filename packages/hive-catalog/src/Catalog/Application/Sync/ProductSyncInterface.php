<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Sync;

/**
 * Brings the products of another system, such as a PIM, into the catalogue and keeps them up to date. Everything else,
 * such as search, stock pages and the shop, then works as with products made here.
 *
 * Every product is saved on its own and what was loaded is let go of after it, so call this from a command or a message
 * handler, not in the middle of other work with Doctrine.
 *
 * @api
 *
 * @use-only
 */
interface ProductSyncInterface
{
    /**
     * Makes what is new and changes what is different. A product already here is found by its external id, else by its
     * article number. One that is refused does not stop the others.
     *
     * @param string                    $source   the system's name as editors know it, such as `Akeneo`; always the same
     * @param iterable<IncomingProduct> $products a generator keeps memory low
     */
    public function sync(string $source, iterable $products): SyncReport;

    /**
     * Switches off what the source did not name since then. Call it after a complete run only, with the moment it
     * started; a product that comes back is switched on again.
     *
     * @return int how many were switched off
     */
    public function switchOffMissing(string $source, \DateTimeImmutable $since): int;

    /**
     * Switches off what the source says it removed, such as in a webhook, without waiting for a complete run. A product
     * of another source, or one that is not here, is left alone.
     *
     * @param list<string> $externalIds
     *
     * @return int how many were switched off
     */
    public function switchOff(string $source, array $externalIds): int;

    /**
     * Gives the source's products to the editors, for when the system goes: they stay, and nothing is read-only any more.
     *
     * @return int how many
     */
    public function release(string $source): int;
}
