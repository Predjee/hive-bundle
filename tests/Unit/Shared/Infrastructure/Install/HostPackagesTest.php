<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Install;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Application\Install\InstallBlock;
use Yiggle\Hive\Shared\Infrastructure\Install\HostPackages;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallChoices;
use Yiggle\Hive\Shared\Infrastructure\Install\InstallPlan;

final class HostPackagesTest extends TestCase
{
    public function testComposerGetsWhatIsMissing(): void
    {
        $said = '';
        $result = new HostPackages(sys_get_temp_dir(), '/bin/echo')->require(['yiggle/hive-shop', 'yiggle/hive-picking'], static function (string $text) use (&$said): void {
            $said .= $text;
        });

        self::assertSame(CheckStatus::Ok, $result->status);
        self::assertSame("require --no-interaction yiggle/hive-shop yiggle/hive-picking\n", $said);
    }

    public function testWithoutComposerItSaysWhatToRun(): void
    {
        $result = new HostPackages(sys_get_temp_dir(), '/usr/bin/false')->require(['yiggle/hive-shop'], static fn (string $text): null => null);

        self::assertSame(CheckStatus::Error, $result->status);
        self::assertStringContainsString('composer require yiggle/hive-shop', $result->message);
    }

    public function testTheRestRunsInANewProcessWithTheSameAnswers(): void
    {
        $project = sys_get_temp_dir() . '/hive_bundle/packages_' . bin2hex(random_bytes(4));
        new Filesystem()->dumpFile($project . '/bin/console', '<?php echo implode(" ", array_slice($argv, 1));');
        $said = '';
        $plan = InstallPlan::of(true, [new InstallChoices()->get(InstallBlock::Pim, 'own'), new InstallChoices()->get(InstallBlock::Warehouse, 'picking')]);

        self::assertTrue(new HostPackages($project)->goOn($plan->answers, static function (string $text) use (&$said): void {
            $said .= $text;
        }));
        self::assertSame('yiggle:hive:install --payments --pim=own --warehouse=picking', $said);
        self::assertSame([], $plan->missingPackages(), 'The whole bundle has every part.');
        new Filesystem()->remove($project);
    }
}
