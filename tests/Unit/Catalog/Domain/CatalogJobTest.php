<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJobItem;

final class CatalogJobTest extends TestCase
{
    /**
     * A file of one row, whose links are written once all rows are there.
     */
    public function testAnItemThatFinishesAnEarlierOneIsNotCountedAgain(): void
    {
        $now = new \DateTimeImmutable();
        $job = CatalogJob::queue('import', 'en', [], 2, false, $now);

        $job->record($job->item(0, '2'), null, [], $now);
        $job->record($job->item(1, '2', [
            CatalogJobItem::FINISHES_EARLIER => true,
        ]), null, [], $now);

        self::assertSame([1, 0, true], [$job->getChanged(), $job->getRefused(), $job->isDone()]);
    }
}
