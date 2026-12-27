<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\Process\Process;
use Yiggle\Hive\Shared\Application\Check\CheckResult;

/**
 * Commands that do one thing together, run in a directory of the site.
 *
 * @internal
 */
final readonly class SetupStep
{
    private const int PATIENCE = 900;

    /**
     * Enough to read what went wrong.
     */
    private const int SAID = 600;

    /**
     * @param list<list<string>> $commands
     */
    public function __construct(
        private string $label,
        private string $directory,
        private array $commands,
    ) {
    }

    /**
     * @phpstan-impure
     */
    public function run(): CheckResult
    {
        foreach ($this->commands as $command) {
            $process = new Process($command, $this->directory, timeout: self::PATIENCE);
            if ($process->run() !== 0) {
                $said = trim($process->getErrorOutput()) ?: trim($process->getOutput());

                return CheckResult::error($this->label, \sprintf("%s\nIn %s, run: %s", mb_substr($said, -self::SAID), $this->directory, implode(' ', $command)));
            }
        }

        return CheckResult::ok($this->label, 'Done.');
    }
}
