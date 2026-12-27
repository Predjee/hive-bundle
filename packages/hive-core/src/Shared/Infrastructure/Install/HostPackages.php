<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Infrastructure\Console\InstallCommand;

/**
 * Gets the packages of what the site is going to use.
 *
 * @internal
 */
final readonly class HostPackages
{
    private const string LABEL = 'Packages';

    private const int PATIENCE = 900;

    /**
     * @param string|null $composer null looks for it
     */
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        #[Autowire(env: 'default::COMPOSER_BINARY')]
        private ?string $composer = null,
    ) {
    }

    /**
     * @param list<string>          $packages
     * @param \Closure(string): void $tell     what composer says while it runs
     *
     * @phpstan-impure
     */
    public function require(array $packages, \Closure $tell): CheckResult
    {
        $names = implode(' ', $packages);
        $composer = $this->composer ?? new ExecutableFinder()->find('composer');
        $process = $composer === null ? null : new Process([$composer, 'require', '--no-interaction', ...$packages], $this->projectDir, timeout: self::PATIENCE);
        $process?->run(static fn (string $type, string $text) => $tell($text));

        return $process?->isSuccessful() === true
            ? CheckResult::ok(self::LABEL, \sprintf('Installed %s.', $names))
            : CheckResult::error(self::LABEL, \sprintf('Run "composer require %s", then this command again with the same answers.', $names));
    }

    /**
     * The rest needs classes and configuration this process started without.
     *
     * @param list<string>          $answers
     * @param \Closure(string): void $tell
     *
     * @phpstan-impure
     */
    public function goOn(array $answers, \Closure $tell): bool
    {
        $process = new Process([new PhpExecutableFinder()->find() ?: 'php', $this->projectDir . '/bin/console', InstallCommand::NAME, ...$answers], $this->projectDir, timeout: self::PATIENCE);
        $process->run(static fn (string $type, string $text) => $tell($text));

        return $process->isSuccessful();
    }
}
