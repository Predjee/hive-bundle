<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;

/**
 * What is left once the files are written: caches, tables, the queue, the rights of editors and the admin build. Each step runs
 * in a process of its own, as this one started without the new configuration.
 *
 * @internal
 */
final readonly class HostSetup
{
    /**
     * Sulu's admin build does not run with a newer one.
     */
    private const int NEWEST_NPM = 11;

    /**
     * By label: a console and what to run with it. A console the site does not have is left out.
     */
    private const array CONSOLE_STEPS = [
        'Cache' => ['bin/console', 'cache:clear'],
        'Website cache' => ['bin/websiteconsole', 'cache:clear'],
        'Tables' => ['bin/console', 'doctrine:migrations:migrate', '--allow-no-migration'],
        'Queue' => ['bin/console', 'messenger:setup-transports'],
        'Rights of editors' => ['bin/adminconsole', 'yiggle:hive:grant-rights'],
    ];

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    public function isPossible(): bool
    {
        return is_file($this->projectDir . '/bin/console');
    }

    /**
     * Stops at what fails, as the next step needs it.
     *
     * @phpstan-impure
     *
     * @param \Closure(string): void      $begin before each step, with its label
     * @param \Closure(CheckResult): void $tell  after each step
     *
     * @return bool whether everything went well
     */
    public function run(\Closure $begin, \Closure $tell): bool
    {
        foreach ([...$this->consoleSteps(), ...$this->adminBuild()] as $step) {
            $begin($step->label);
            $result = $step->run();
            $tell($result);
            if ($result->status === CheckStatus::Error) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<SetupStep>
     */
    private function consoleSteps(): array
    {
        $php = new PhpExecutableFinder()->find() ?: 'php';
        $steps = [];
        foreach (self::CONSOLE_STEPS as $label => $command) {
            if (is_file($this->projectDir . '/' . $command[0])) {
                $steps[] = new SetupStep($label, $this->projectDir, [[$php, ...$command, '--no-interaction']]);
            }
        }

        return $steps;
    }

    /**
     * @return list<SetupStep> none without an admin
     */
    private function adminBuild(): array
    {
        $directory = $this->projectDir . '/' . \dirname(HostAdminBuild::PACKAGE_FILE);
        if (! is_file($this->projectDir . '/' . HostAdminBuild::PACKAGE_FILE)) {
            return [];
        }
        // npm keeps its copy of a local package, so without this an update does not come along.
        new Filesystem()->remove($directory . '/node_modules/@yiggle');

        return [new SetupStep('Admin build', $directory, [[...self::npm(), 'install', '--no-audit', '--no-fund'], [...self::npm(), 'run', 'build']])];
    }

    /**
     * Without npm the step fails and says what to run.
     *
     * @return list<string>
     */
    private static function npm(): array
    {
        $npm = new ExecutableFinder()->find('npm', 'npm') ?? 'npm';
        $version = new Process([$npm, '--version']);
        $version->run();

        return (int) $version->getOutput() > self::NEWEST_NPM ? ['npx', '-y', 'npm@' . self::NEWEST_NPM] : [$npm];
    }
}
