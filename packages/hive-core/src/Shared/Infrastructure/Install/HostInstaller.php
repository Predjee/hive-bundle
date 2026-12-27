<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Check\CheckResult;

/**
 * For hosts without Flex: adds what a recipe would, never changes what the host has.
 *
 * @internal
 */
final readonly class HostInstaller
{
    public const string ROUTES_FILE = 'config/routes/yiggle_hive.yaml';

    public const string CONTROLLERS_FILE = 'assets/controllers.json';

    private const string ROUTES_LABEL = 'Routes';

    private const string CONTROLLERS_LABEL = 'Stimulus controllers';

    private const string ROUTES = <<<'YAML'
        # Added by bin/console yiggle:hive:install.
        yiggle_hive_admin:
            resource: '@YiggleHiveBundle/config/routes/admin.yaml'

        yiggle_hive_website:
            resource: '@YiggleHiveBundle/config/routes/website.yaml'

        YAML;

    private const string WHOLE = '@yiggle/hive-bundle';

    private const string CORE = '@yiggle/hive-core';

    private const string INSTALL_HINT = 'run bin/console yiggle:hive:install';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        private InstalledPackage $package = new InstalledPackage(),
    ) {
    }

    /**
     * @phpstan-impure reads, and on install writes, the host's files
     */
    public function routes(bool $install): CheckResult
    {
        foreach ($this->routeFiles() as $file) {
            $content = (string) file_get_contents($this->projectDir . '/' . $file);
            if (str_contains($content, '@YiggleHiveBundle/config/routes/') || preg_match('/type:\s*[\'"]?yiggle_hive\b/', $content) === 1) {
                return CheckResult::ok(self::ROUTES_LABEL, \sprintf('Imported in %s.', $file));
            }
        }

        if (! $install) {
            return CheckResult::error(self::ROUTES_LABEL, 'The website and admin routes are not imported; ' . self::INSTALL_HINT . '.');
        }

        $target = $this->projectDir . '/' . self::ROUTES_FILE;
        if (! is_dir(\dirname($target)) && ! mkdir(\dirname($target), 0o777, true) && ! is_dir(\dirname($target))) {
            return CheckResult::error(self::ROUTES_LABEL, \sprintf('Cannot create the directory of %s.', self::ROUTES_FILE));
        }
        file_put_contents($target, self::ROUTES);

        return CheckResult::ok(self::ROUTES_LABEL, \sprintf('Created %s.', self::ROUTES_FILE));
    }

    /**
     * Sulu does not see a new file in `config/packages` until something it knows changed, so its cache would hide what was installed.
     */
    public function refresh(): void
    {
        $bundles = $this->projectDir . '/config/bundles.php';
        if (is_file($bundles)) {
            touch($bundles, time() + 1);
        }
    }

    /**
     * @phpstan-impure reads, and on install writes, the host's files
     */
    public function controllers(bool $install): CheckResult
    {
        $available = $this->bundleControllers();
        $path = $this->projectDir . '/' . self::CONTROLLERS_FILE;
        if (! is_file($path) && ! $install) {
            return CheckResult::warning(self::CONTROLLERS_LABEL, \sprintf('%s does not exist, so the form runs without its controllers; install symfony/stimulus-bundle and %s.', self::CONTROLLERS_FILE, self::INSTALL_HINT));
        }
        $json = self::controllersJson($path);
        if (\is_string($json)) {
            return CheckResult::error(self::CONTROLLERS_LABEL, $json);
        }
        $package = '@' . $this->package->name();
        $moved = $install && self::moveTo($package, $json->controllers);
        $registered = $json->controllers->{$package} ?? new \stdClass();
        if (! $registered instanceof \stdClass) {
            return CheckResult::error(self::CONTROLLERS_LABEL, \sprintf('"%s" in %s is not an object.', $package, self::CONTROLLERS_FILE));
        }
        $missing = array_values(array_filter(array_keys($available), static fn (string $name): bool => ! isset($registered->{$name})));

        if (! $install) {
            return self::registration(\count($available), $missing);
        }
        if ($missing === [] && ! $moved && is_file($path)) {
            return CheckResult::ok(self::CONTROLLERS_LABEL, \sprintf('All %d controllers were already registered in %s.', \count($available), self::CONTROLLERS_FILE));
        }

        $json->controllers->{$package} = $registered;

        return self::register($path, $json, $registered, array_intersect_key($available, array_flip($missing)));
    }

    /**
     * @param array<string, mixed> $missing what each missing controller is registered with, by name
     */
    private static function register(string $path, \stdClass $json, \stdClass $registered, array $missing): CheckResult
    {
        foreach ($missing as $name => $controller) {
            $registered->{$name} = $controller;
        }

        return self::write($path, $json, array_map(strval(...), array_keys($missing)));
    }

    /**
     * A site that went from the whole bundle to some of its packages, or back, has them under the other name.
     */
    private static function moveTo(string $package, \stdClass $controllers): bool
    {
        $other = $package === self::WHOLE ? self::CORE : self::WHOLE;
        if (! isset($controllers->{$other})) {
            return false;
        }
        $controllers->{$package} ??= $controllers->{$other};
        unset($controllers->{$other});

        return true;
    }

    /**
     * @return list<string>
     */
    private function routeFiles(): array
    {
        $files = [];
        foreach (['config/routes.*', 'config/routes/*.*', 'config/routes/*/*.*'] as $pattern) {
            foreach (array_filter(glob($this->projectDir . '/' . $pattern) ?: [], self::isRouteFile(...)) as $file) {
                $files[] = substr($file, \strlen($this->projectDir) + 1);
            }
        }

        return $files;
    }

    /**
     * @return array<string, \stdClass>
     */
    private function bundleControllers(): array
    {
        $package = json_decode((string) file_get_contents($this->package->path('assets/package.json')), true, flags: \JSON_THROW_ON_ERROR);
        $controllers = \is_array($package) && \is_array($package['symfony']['controllers'] ?? null) ? $package['symfony']['controllers'] : [];

        $options = [];
        foreach ($controllers as $name => $controller) {
            if (! \is_string($name) || ! \is_array($controller)) {
                continue;
            }
            $options[$name] = (object) array_filter([
                'enabled' => $controller['enabled'] ?? true,
                'fetch' => $controller['fetch'] ?? 'eager',
                'autoimport' => $controller['autoimport'] ?? null,
            ], static fn (mixed $value): bool => $value !== null);
        }

        return $options;
    }

    /**
     * @param list<string> $missing
     */
    private static function registration(int $available, array $missing): CheckResult
    {
        return $missing === []
            ? CheckResult::ok(self::CONTROLLERS_LABEL, \sprintf('All %d controllers are registered in %s.', $available, self::CONTROLLERS_FILE))
            : CheckResult::warning(self::CONTROLLERS_LABEL, \sprintf('Not registered in %s: %s; %s.', self::CONTROLLERS_FILE, implode(', ', $missing), self::INSTALL_HINT));
    }

    /**
     * A new file starts empty; the message says why an existing one cannot be read.
     */
    private static function controllersJson(string $path): \stdClass|string
    {
        $json = is_file($path) ? json_decode((string) file_get_contents($path), false) : (object) [
            'controllers' => new \stdClass(),
            'entrypoints' => [],
        ];
        if (! $json instanceof \stdClass) {
            return \sprintf('%s is not valid JSON.', self::CONTROLLERS_FILE);
        }
        if (! ($json->controllers ?? null) instanceof \stdClass) {
            $json->controllers = new \stdClass();
        }

        return $json;
    }

    /**
     * @param list<string> $added
     */
    private static function write(string $path, \stdClass $json, array $added): CheckResult
    {
        $isNew = ! is_file($path);
        if (! is_dir(\dirname($path))) {
            mkdir(\dirname($path), 0o777, true);
        }
        file_put_contents($path, json_encode($json, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR) . "\n");

        return CheckResult::ok(self::CONTROLLERS_LABEL, $added === []
            ? \sprintf('%s %s.', $isNew ? 'Created' : 'Updated', self::CONTROLLERS_FILE)
            : \sprintf('Registered %s in %s.', implode(', ', $added), self::CONTROLLERS_FILE));
    }

    private static function isRouteFile(string $file): bool
    {
        return is_file($file) && \in_array(pathinfo($file, \PATHINFO_EXTENSION), ['yaml', 'yml', 'php', 'xml'], true);
    }
}
