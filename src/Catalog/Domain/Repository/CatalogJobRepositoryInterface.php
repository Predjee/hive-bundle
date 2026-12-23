<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Repository;

use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;

/**
 * @internal
 */
interface CatalogJobRepositoryInterface
{
    public function get(string $id): ?CatalogJob;

    public function add(CatalogJob $job): void;

    public function addItem(CatalogJobItem $item): void;

    /**
     * Writes the queued job and its items now, so the worker that picks it up finds them.
     */
    public function save(): void;

    public function item(CatalogJob $job, int $position): ?CatalogJobItem;

    /**
     * @return list<CatalogJobItem> the next items after the job's position, in order
     */
    public function nextItems(CatalogJob $job, int $limit): array;

    /**
     * @return list<CatalogJobItem> the refused items, in order
     */
    public function refusedItems(CatalogJob $job, int $limit): array;
}
