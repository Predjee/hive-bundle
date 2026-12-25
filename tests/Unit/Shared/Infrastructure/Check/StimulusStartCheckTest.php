<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Check;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Infrastructure\Check\StimulusStartCheck;

final class StimulusStartCheckTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/hive-stimulus-' . bin2hex(random_bytes(4));
        mkdir($this->projectDir . '/assets', recursive: true);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->projectDir . '/assets/*') ?: []);
        rmdir($this->projectDir . '/assets');
        rmdir($this->projectDir);
    }

    public function testABootstrapThatOnlyHoldsCommentsFails(): void
    {
        file_put_contents($this->projectDir . '/assets/stimulus_bootstrap.js', "// register any custom, 3rd party controllers here\n");

        self::assertSame(CheckStatus::Error, $this->outcome());
    }

    public function testTheRecipesBootstrapPasses(): void
    {
        file_put_contents($this->projectDir . '/assets/stimulus_bootstrap.js', "import { startStimulusApp } from '@symfony/stimulus-bundle';\nconst app = startStimulusApp();\n");

        self::assertSame(CheckStatus::Ok, $this->outcome());
    }

    public function testWithoutABootstrapTheCheckIsSkipped(): void
    {
        self::assertSame(CheckStatus::Skipped, $this->outcome());
    }

    private function outcome(): CheckStatus
    {
        return new StimulusStartCheck($this->projectDir)->check()[0]->status;
    }
}
