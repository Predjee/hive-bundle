<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\Component\Process\Process;

/**
 * Asks the project itself, in a process of its own: Mate has no kernel of the site.
 *
 * @internal
 */
final readonly class ProjectConsole
{
    private const int SECONDS = 60;

    public function __construct(
        private string $projectDir,
    ) {
    }

    /**
     * @return array{ok: bool, output: string}
     */
    public function run(string ...$command): array
    {
        // Wide, or the console breaks class names over two lines.
        $process = new Process([\PHP_BINARY, 'bin/console', ...array_values($command), '--no-ansi', '--no-interaction'], $this->projectDir, [
            'COLUMNS' => '240',
        ], timeout: self::SECONDS);
        $process->run();

        return [
            'ok' => $process->isSuccessful(),
            'output' => trim($process->getOutput() . "\n" . $process->getErrorOutput()),
        ];
    }
}
