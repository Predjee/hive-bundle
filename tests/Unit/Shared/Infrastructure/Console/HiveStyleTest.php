<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Console;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Infrastructure\Console\HiveStyle;

final class HiveStyleTest extends TestCase
{
    private const string STEP = 'Outside development, where every site has two of them, clear the first and the second: bin/adminconsole cache:clear and after it bin/websiteconsole cache:clear';

    public function testWithoutColoursAWordSaysHowItWentOnOneLine(): void
    {
        $output = new BufferedOutput();
        $style = new HiveStyle(new ArrayInput([]), $output);
        $style->banner('Is everything set up?');
        $style->busy('Tables');
        $style->result(CheckResult::error('Tables', self::STEP . ' <info>'));

        $said = $output->fetch();
        self::assertStringContainsString('Yiggle Hive: Is everything set up?', $said);
        self::assertStringContainsString(' FAIL Tables' . str_repeat(' ', 23) . self::STEP . " <info>\n", $said);
        self::assertDoesNotMatchRegularExpression('/[▀▄█◌\e]/u', $said);
    }

    public function testAnAnswerBreaksBetweenWords(): void
    {
        putenv('COLUMNS=60');
        $output = new BufferedOutput(decorated: true);
        new HiveStyle(new ArrayInput([]), $output)->answer('Forms, Product catalogue, Commerce & payments, Webshop, Customer accounts');
        putenv('COLUMNS');

        self::assertSame("   Forms, Product catalogue, Commerce & payments, Webshop,\n   Customer accounts\n", $output->fetch());
    }

    public function testACommandToCopyStaysOnOneLine(): void
    {
        putenv('COLUMNS=60');
        $output = new BufferedOutput(decorated: true);
        new HiveStyle(new ArrayInput([]), $output)->steps([self::STEP]);
        putenv('COLUMNS');

        $lines = explode("\n", trim((string) preg_replace('/\e\[[\d;]*m/', '', $output->fetch())));
        self::assertGreaterThan(2, \count($lines));
        foreach (['bin/adminconsole cache:clear', 'bin/websiteconsole cache:clear'] as $command) {
            self::assertCount(1, array_filter($lines, static fn (string $line): bool => str_contains($line, $command)));
        }
    }
}
