<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Processing\Infrastructure\Monitoring;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Yiggle\Hive\Processing\Application\Monitoring\Signal;
use Yiggle\Hive\Processing\Infrastructure\Monitoring\SetupSignalProvider;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\DashboardSetupCheckInterface;

final class SetupSignalProviderTest extends TestCase
{
    public function testOnlyProblemsAreListedAndTheWorstDecides(): void
    {
        $signal = $this->signal(
            [CheckResult::ok('Mailer transport', 'Configured.'), CheckResult::warning('Invoice layout', 'The QR block stays empty.')],
            [CheckResult::error('Mail sender', 'The default sender cannot send.'), CheckResult::skipped('Peppol e-invoices', 'Off.')],
        );

        self::assertSame('error', $signal->status->value);
        self::assertSame(2, $signal->count);
        self::assertSame(['Invoice layout: The QR block stays empty.', 'Mail sender: The default sender cannot send.'], $signal->details);
    }

    public function testASetupWithoutFindingsIsOk(): void
    {
        $signal = $this->signal([CheckResult::ok('Mail sender', 'Fine.')]);

        self::assertSame(['ok', 0, []], [$signal->status->value, $signal->count, $signal->details]);
    }

    public function testACheckThatBreaksIsAFindingNotABrokenDashboard(): void
    {
        $broken = $this->createStub(DashboardSetupCheckInterface::class);
        $broken->method('check')->willThrowException(new \RuntimeException('Access point unreachable'));

        $signal = new SetupSignalProvider([$broken], new ArrayAdapter())->signals(new \DateTimeImmutable())[0];

        self::assertSame('error', $signal->status->value);
        self::assertStringEndsWith(': Access point unreachable', $signal->details[0]);
    }

    public function testTheResultIsKeptForAWhile(): void
    {
        $calls = 0;
        $check = $this->createStub(DashboardSetupCheckInterface::class);
        $check->method('check')->willReturnCallback(static function () use (&$calls): array {
            ++$calls;

            return [];
        });
        $provider = new SetupSignalProvider([$check], new ArrayAdapter());

        $provider->signals(new \DateTimeImmutable());
        $provider->signals(new \DateTimeImmutable());

        self::assertSame(1, $calls, 'A check that calls an access point does not run on every dashboard refresh.');
    }

    /**
     * @param list<CheckResult> ...$results one list per check
     */
    private function signal(array ...$results): Signal
    {
        $checks = [];
        foreach ($results as $list) {
            $check = $this->createStub(DashboardSetupCheckInterface::class);
            $check->method('check')->willReturn($list);
            $checks[] = $check;
        }

        return new SetupSignalProvider($checks, new ArrayAdapter())->signals(new \DateTimeImmutable())[0];
    }
}
