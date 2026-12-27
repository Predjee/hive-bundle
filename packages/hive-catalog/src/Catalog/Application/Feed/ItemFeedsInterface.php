<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Feed;

/**
 * For a field on every sellable item that another system keeps up to date, by article number: finds the items, saves in
 * batches, and remembers whose the field is, so editors read it and do not type over it. The stock and the shop's
 * prices are kept this way; use it for `ItemFieldsInterface` fields of your own.
 *
 * Loaded entities are let go of after each batch, so call this from a command or a message handler, not in the middle of
 * other work with Doctrine.
 *
 * @api
 *
 * @use-only
 */
interface ItemFeedsInterface
{
    /**
     * @template T
     *
     * @param string                      $source the system's name as editors know it, always the same
     * @param string                      $field  the name of the form field
     * @param iterable<string, T>         $values by article number; a generator keeps memory low
     * @param callable(FedItem, T): bool  $write  stores one value and tells whether it was different
     */
    public function run(string $source, string $field, iterable $values, callable $write): FeedReport;

    /**
     * Gives the field back to the editors, for when the system goes. The values stay.
     *
     * @return int how many items
     */
    public function release(string $source, string $field): int;

    /**
     * Call this before an editor's change is stored.
     *
     * @throws \Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation when another system keeps the field
     */
    public function guard(string $itemId, string $field): void;
}
