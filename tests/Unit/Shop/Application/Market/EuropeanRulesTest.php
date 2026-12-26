<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application\Market;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shop\Application\Market\EuropeanRules;
use Yiggle\Hive\Shop\Application\Market\SellingFacts;

final class EuropeanRulesTest extends TestCase
{
    public function testItSaysWhatIsMissing(): void
    {
        self::assertCount(3, new EuropeanRules()->check(new SellingFacts(['DE'], true, false, false, 0)));
        self::assertSame([], new EuropeanRules()->check(new SellingFacts(['DE'], true, true, true, 30)));
    }

    public function testAShopForBusinessesOnlyNeedsNoneOfIt(): void
    {
        self::assertSame([], new EuropeanRules()->check(new SellingFacts(['DE'], false, false, false, 0)));
    }

    public function testItCoversTheEuAndItsNeighboursWithTheSameRulesOnly(): void
    {
        $rules = new EuropeanRules();

        self::assertSame(['NL', 'NO'], array_values(array_filter(['NL', 'NO', 'GB', 'CH', 'US'], $rules->covers(...))));
    }
}
