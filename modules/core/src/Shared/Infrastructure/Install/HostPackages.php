<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;

/**
 * Gets the packages of outside services with Composer, with the configuration and routes they need.
 *
 * @internal
 */
final readonly class HostPackages
{
    private const string BUNDLES = 'config/bundles.php';

    private const string HEADER = "# Added by bin/console yiggle:hive:install.\n";

    private const string BUNDLE = 'yiggle/hive-bundle';

    /**
     * @param list<string>|null $composer the command, null to look for it
     */
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        private ?array $composer = null,
    ) {
    }

    public function has(Service $service): bool
    {
        return InstalledVersions::isInstalled($service->package()) || $this->isThere($service);
    }

    /**
     * @phpstan-impure writes the host's files and runs Composer
     */
    public function add(Service $service): CheckResult
    {
        if ($this->has($service)) {
            return CheckResult::ok($service->label(), 'Is there already.');
        }
        // First, as Composer clears the cache afterwards, and the new bundle does not start without them.
        $written = $this->writeFiles($service);
        $require = [...$this->composer(), 'require', $service->requirement(self::version()), '--no-interaction'];
        $result = new SetupStep($service->label(), $this->projectDir, [$require])->run();
        if (! $this->isThere($service)) {
            new Filesystem()->remove($written);

            return CheckResult::warning($service->label(), \sprintf("Not installed; the rest goes on.\n%s\nThen run this installer again.", $result->message));
        }
        $this->register($service);
        $this->declareVariables($service);

        return $result->status === CheckStatus::Error ? $result : CheckResult::ok($service->label(), \sprintf('Installed %s.', $service->package()));
    }

    private function isThere(Service $service): bool
    {
        return is_dir($this->path('vendor/' . $service->package()));
    }

    /**
     * @return list<string> the files that are new
     */
    private function writeFiles(Service $service): array
    {
        $bundle = $service->bundle();
        if ($bundle === null) {
            return [];
        }
        $name = basename(str_replace('\\', '/', $bundle));
        $key = str_replace('yiggle/hive-', 'hive_', $service->package());
        $files = [
            $this->path('config/packages/' . $key . '.yaml') => [
                $key => array_map(static fn (string $variable): string => '%env(' . $variable . ')%', array_flip($service->environment())),
            ],
            ...$service->hasRoutes() ? [
                $this->path('config/routes/' . $key . '.yaml') => [
                    $key => [
                        'resource' => '@' . $name . '/config/routes.php',
                    ],
                ],
            ] : [],
        ];
        $new = array_filter($files, static fn (string $file): bool => ! is_file($file), \ARRAY_FILTER_USE_KEY);
        foreach ($new as $file => $contents) {
            new Filesystem()->dumpFile($file, self::HEADER . Yaml::dump($contents, 4));
        }

        return array_keys($new);
    }

    /**
     * Symfony Flex does this by itself.
     */
    private function register(Service $service): void
    {
        $file = $this->path(self::BUNDLES);
        $bundles = is_file($file) ? (string) file_get_contents($file) : '';
        $end = strrpos($bundles, '];');
        $bundle = $service->bundle();
        if ($bundle !== null && $end !== false && ! str_contains($bundles, $bundle)) {
            new Filesystem()->dumpFile($file, substr($bundles, 0, $end) . '    ' . $bundle . "::class => ['all' => true],\n" . substr($bundles, $end));
        }
    }

    /**
     * Empty in .env, as the keys themselves belong in .env.local or a vault.
     */
    private function declareVariables(Service $service): void
    {
        $file = $this->path('.env');
        $has = is_file($file) ? (string) file_get_contents($file) : '';
        $missing = array_filter(array_keys($service->environment()), static fn (string $variable): bool => preg_match('/^' . $variable . '=/m', $has) !== 1);
        if ($missing !== []) {
            new Filesystem()->appendToFile($file, \sprintf("\n###> %1\$s ###\n%2\$s=\n###< %1\$s ###\n", $service->package(), implode("=\n", $missing)));
        }
    }

    /**
     * Without Composer the step fails and says what to run.
     *
     * @return list<string>
     */
    private function composer(): array
    {
        return $this->composer ?? (is_file($this->path('composer.phar')) ? [\PHP_BINARY, 'composer.phar'] : [new ExecutableFinder()->find('composer', 'composer') ?? 'composer']);
    }

    /**
     * With the number a branch goes by: "dev-main || 1.0.x-dev".
     */
    private static function version(): ?string
    {
        return InstalledVersions::isInstalled(self::BUNDLE) ? InstalledVersions::getVersionRanges(self::BUNDLE) : null;
    }

    private function path(string $file): string
    {
        return $this->projectDir . '/' . $file;
    }
}
