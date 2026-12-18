<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Invoicing\Application\EInvoice\Peppol\PeppolAccessPoints;
use Yiggle\Hive\Invoicing\Infrastructure\Check\PeppolCheck;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Tests\Support\Invoicing\FakePeppolAccessPoint;

final class PeppolCheckTest extends TestCase
{
    public function testItIsSkippedWhileOffAndFailsForAnUnknownAccessPoint(): void
    {
        self::assertSame(CheckStatus::Skipped, $this->check(false, 'fake')[0]->status);
        self::assertSame(CheckStatus::Error, $this->check(true, 'other')[0]->status);
        self::assertSame(CheckStatus::Ok, $this->check(true, 'fake')[0]->status);
    }

    /**
     * @return list<CheckResult>
     */
    private function check(bool $enabled, string $alias): array
    {
        return new PeppolCheck(new PeppolAccessPoints(new ServiceLocator([
            'fake' => static fn (): FakePeppolAccessPoint => new FakePeppolAccessPoint([]),
        ]), $enabled, $alias))->check();
    }
}
