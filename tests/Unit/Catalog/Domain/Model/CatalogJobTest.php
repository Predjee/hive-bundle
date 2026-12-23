<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobStatus;

final class CatalogJobTest extends TestCase
{
    public function testAJobWorksThroughItsTargetsBatchByBatch(): void
    {
        $job = CatalogJob::queue('activate', 'en', [], ['a', 'b', 'c', 'a'], new \DateTimeImmutable());
        self::assertSame(3, $job->total(), 'A product is changed once.');

        self::assertSame(['a', 'b'], $job->nextBatch(2));
        $job->record('a', null);
        $job->record('b', 'yiggle_hive.catalog.bulk.error.axis', [
            '{code}' => 'size',
        ]);
        $job->advance(2, new \DateTimeImmutable());
        self::assertSame(CatalogJobStatus::Running, $job->getStatus());

        self::assertSame(['c'], $job->nextBatch(2));
        $job->record('c', null);
        $job->advance(1, new \DateTimeImmutable());

        self::assertSame(CatalogJobStatus::Done, $job->getStatus());
        self::assertSame([2, 1], [$job->getChanged(), $job->getRefusedCount()]);
        self::assertSame([[
            'subject' => 'b',
            'reason' => 'yiggle_hive.catalog.bulk.error.axis',
            'parameters' => [
                '{code}' => 'size',
            ],
        ]], $job->getRefusals());
        self::assertNotNull($job->getFinishedAt());
    }

    public function testAJobWithoutProductsIsDoneAtOnce(): void
    {
        self::assertSame(CatalogJobStatus::Done, CatalogJob::queue('activate', 'en', [], [], new \DateTimeImmutable())->getStatus());
    }

    public function testOnlyTheFirstRefusalsAreKeptButAllAreCounted(): void
    {
        $job = CatalogJob::queue('activate', 'en', [], ['a'], new \DateTimeImmutable());
        for ($i = 0; $i < CatalogJob::KEPT_REFUSALS + 5; ++$i) {
            $job->record((string) $i, 'reason');
        }

        self::assertCount(CatalogJob::KEPT_REFUSALS, $job->getRefusals());
        self::assertSame(CatalogJob::KEPT_REFUSALS + 5, $job->getRefusedCount());
    }
}
