<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobStatus;

final class CatalogJobTest extends TestCase
{
    public function testAJobCountsItsItemsAndFinishesAfterTheLast(): void
    {
        $job = CatalogJob::queue('bulk_edit', 'en', [], 2, false, new \DateTimeImmutable());
        $first = $job->item(0, 'a');
        $second = $job->item(1, 'b');

        $job->record($first, null, [], new \DateTimeImmutable());
        self::assertSame(CatalogJobStatus::Running, $job->getStatus());
        $job->record($second, 'yiggle_hive.catalog.bulk.error.axis', [
            '{code}' => 'size',
        ], new \DateTimeImmutable());

        self::assertTrue($job->isDone());
        self::assertSame([2, 1, 1], [$job->getPosition(), $job->getChanged(), $job->getRefused()]);
        self::assertSame([
            'yiggle_hive.catalog.bulk.error.axis', [
                '{code}' => 'size',
            ]], [$second->getRefusal(), $second->getRefusalParameters()]);
        self::assertNull($first->getRefusal());
        self::assertNotNull($job->getFinishedAt());
    }

    public function testAJobWithoutItemsIsDoneAtOnce(): void
    {
        self::assertTrue(CatalogJob::queue('bulk_edit', 'en', [], 0, false, new \DateTimeImmutable())->isDone());
    }

    public function testARetriedItemIsNotCountedPastTheEnd(): void
    {
        $job = CatalogJob::queue('bulk_edit', 'en', [], 1, true, new \DateTimeImmutable());
        $job->record($job->item(0, 'a'), null, [], new \DateTimeImmutable());

        self::assertSame(1, $job->getPosition());
        self::assertTrue($job->isTrial());
    }
}
