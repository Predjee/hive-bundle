<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Application\Check\CheckResult;

/**
 * Adds the bundle's admin to the site's Sulu build: a package and an import.
 *
 * @internal
 */
final readonly class HostAdminBuild
{
    public const string PACKAGE_FILE = 'assets/admin/package.json';

    public const string APP_FILE = 'assets/admin/app.js';

    private const string LABEL = 'Sulu admin';

    private const string PACKAGE = '@yiggle/hive-bundle';

    private const string LOCK_FILE = 'assets/admin/package-lock.json';

    private const string OURS = '~^file:\.\./\.\./vendor/yiggle/hive-(bundle|core)/assets/admin/?$~';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        private InstalledPackage $package = new InstalledPackage(),
    ) {
    }

    /**
     * @phpstan-impure writes the host's files
     */
    public function install(): CheckResult
    {
        [$packageFile, $appFile] = [$this->projectDir . '/' . self::PACKAGE_FILE, $this->projectDir . '/' . self::APP_FILE];
        $package = is_file($packageFile) ? json_decode((string) file_get_contents($packageFile)) : null;
        if (! $package instanceof \stdClass || ! is_file($appFile)) {
            return CheckResult::warning(self::LABEL, \sprintf('No %s and %s to add the admin to; see docs/user/installation.md, step 3.', self::PACKAGE_FILE, self::APP_FILE));
        }
        $dependencies = ($package->dependencies ?? null) instanceof \stdClass ? $package->dependencies : new \stdClass();
        $app = (string) file_get_contents($appFile);
        $source = \sprintf('file:../../vendor/%s/assets/admin/', $this->package->name());
        $isKnown = self::isRight($dependencies->{self::PACKAGE} ?? null, $source);
        $isImported = str_contains($app, self::PACKAGE);
        if (! $isKnown) {
            $dependencies->{self::PACKAGE} = $source;
            $package->dependencies = $dependencies;
            file_put_contents($packageFile, json_encode($package, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR) . "\n");
            $this->moveInLock($source);
        }
        if (! $isImported) {
            file_put_contents($appFile, rtrim($app) . "\nimport '" . self::PACKAGE . "';\n");
        }

        return CheckResult::ok(self::LABEL, $isKnown && $isImported ? 'The bundle was already in the build.' : \sprintf('Added to %s and %s.', self::PACKAGE_FILE, self::APP_FILE));
    }

    /**
     * npm reads the old path from its lock, and stops when that package is gone.
     */
    private function moveInLock(string $source): void
    {
        $file = $this->projectDir . '/' . self::LOCK_FILE;
        if (is_file($file)) {
            file_put_contents($file, preg_replace('~file:\.\./\.\./vendor/yiggle/hive-(bundle|core)/assets/admin(?=/?")~', rtrim($source, '/'), (string) file_get_contents($file)));
        }
    }

    /**
     * Another way to it is the site's own; the other package of ours is gone.
     */
    private static function isRight(mixed $current, string $source): bool
    {
        return \is_string($current) && ($current === $source || preg_match(self::OURS, $current) !== 1);
    }
}
