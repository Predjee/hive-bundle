<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application\Fit;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\Fit\NumberSpan;

final class NumberSpanTest extends TestCase
{
    public function testAnOpenEndRunsToWhatIsKnownOrAllowed(): void
    {
        $spans = [new NumberSpan(2012, 2013), new NumberSpan(2015, null), new NumberSpan(null, 2010)];

        self::assertSame(['2010', '2012', '2013', '2015'], NumberSpan::numbers($spans, new NumberSpan(null, null)));
        self::assertSame(['2009', '2010', '2012', '2013', '2015', '2016'], NumberSpan::numbers($spans, new NumberSpan(2009, 2016)));
    }

    public function testNothingKnownOrTooMuchIsNoQuestion(): void
    {
        self::assertSame([], NumberSpan::numbers([], new NumberSpan(null, null)));
        self::assertSame([], NumberSpan::numbers([new NumberSpan(0, 1_000_000)], new NumberSpan(null, null)));
        self::assertSame([], NumberSpan::numbers([new NumberSpan(0, 400), new NumberSpan(401, 800)], new NumberSpan(null, null)));
        self::assertSame([], NumberSpan::numbers([new NumberSpan(2015, null)], new NumberSpan(null, 2012)));
    }
}
