<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Console;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Infrastructure\Console\Ticks;

final class TicksTest extends TestCase
{
    private const array LABELS = [
        'forms' => 'Forms',
        'crm' => 'CRM',
        'account' => 'Customer accounts',
    ];

    private const array NEEDS = [
        'crm' => ['forms'],
        'account' => ['crm'],
    ];

    public function testALineTakesWhatItNeedsAlongAndLeavesWithWhatNeedsIt(): void
    {
        $ticks = new Ticks(self::LABELS, self::NEEDS, []);
        $ticks->move(-1);
        self::assertTrue($ticks->isAt('account'), 'Above the first line is the last.');
        $ticks->toggle();
        self::assertSame(['forms', 'crm', 'account'], $ticks->keys());

        $ticks->move(2);
        self::assertTrue($ticks->isAt('crm'));
        $ticks->toggle();
        self::assertSame(['forms'], $ticks->keys());
    }

    public function testOneOfThemIsWhereSomebodyStands(): void
    {
        $ticks = Ticks::one(self::LABELS, 'crm');
        self::assertSame(['crm'], $ticks->keys());
        $ticks->toggle();
        $ticks->move(1);
        self::assertSame(['account'], $ticks->keys());
    }

    public function testWhatIsInstalledStays(): void
    {
        $ticks = new Ticks(self::LABELS, self::NEEDS, ['forms', 'crm'], ['crm', 'forms']);
        $ticks->toggle();

        self::assertSame(['forms', 'crm'], $ticks->keys());
    }
}
