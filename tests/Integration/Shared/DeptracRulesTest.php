<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Shared;

use PHPUnit\Framework\TestCase;

final class DeptracRulesTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    public function testTheCatalogueMayNotUseAnotherContextThanShared(): void
    {
        $process = proc_open(
            [\PHP_BINARY, 'vendor/bin/deptrac', 'analyse', '--config-file=deptrac.php', '--no-progress', '--no-cache', '--formatter=json'],
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            self::ROOT,
            // Kernel tests set SHELL_VERBOSITY to -1, which silences any console child.
            [
                ...getenv(),
                'HIVE_DEPTRAC_FIXTURES' => '1',
                'SHELL_VERBOSITY' => '0',
            ],
        );
        self::assertIsResource($process);
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        proc_close($process);
        self::assertNotSame('', $output, $errors);

        /** @var array{Report: array{Violations: int}, files: array<string, array{messages: list<array{message: string}>}>} $report */
        $report = json_decode($output, true, flags: \JSON_THROW_ON_ERROR);
        $messages = array_merge(...array_column(array_values($report['files']), 'messages'));

        self::assertSame(1, $report['Report']['Violations'], $output);
        self::assertStringContainsString('Catalog\Domain\Fixture\CatalogUsesForm must not depend on Yiggle\Hive\Form\Domain\Model\Form', $messages[0]['message']);
    }
}
