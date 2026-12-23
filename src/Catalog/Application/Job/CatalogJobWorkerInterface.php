<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Job;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;

/**
 * Does one kind of job, item by item. What an item changes is kept when the item succeeds; when it is refused, or
 * the job is a trial, its changes are dropped.
 *
 * @internal
 */
#[AutoconfigureTag(self::TAG)]
interface CatalogJobWorkerInterface
{
    public const string TAG = 'yiggle_hive.catalog.job_worker';

    public static function kind(): string;

    /**
     * @throws ItemRefused
     */
    public function work(CatalogJob $job, CatalogJobItem $item): void;
}
