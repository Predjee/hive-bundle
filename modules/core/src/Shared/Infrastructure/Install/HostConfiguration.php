<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Shared\Application\Check\CheckResult;

/**
 * The site's own configuration of the bundle: written when there is none, and never changed once somebody edited it.
 *
 * @internal
 */
final readonly class HostConfiguration
{
    public const string FILE = 'config/packages/yiggle_hive.yaml';

    private const string HEADER = "# Added by bin/console yiggle:hive:install.\n";

    private const string LABEL = 'Configuration';

    private const array PLACES = ['config/packages/*.*', 'config/packages/*/*.*', 'config/*.*'];

    /**
     * Symfony writes these itself, with every option of every bundle in them.
     */
    private const array GENERATED = ['schema.json', 'reference.php'];

    /**
     * @param array<string, mixed> $current what the site runs with now
     */
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
        #[Autowire(param: 'yiggle_hive.config')]
        private array $current,
    ) {
    }

    /**
     * The file that configures the bundle, relative to the project; null when none does.
     */
    public function file(): ?string
    {
        $files = array_merge(...array_map(fn (string $pattern): array => glob($this->projectDir . '/' . $pattern) ?: [], self::PLACES));
        $own = array_find($files, self::configuresTheBundle(...));

        return $own === null ? null : substr($own, \strlen($this->projectDir) + 1);
    }

    private static function configuresTheBundle(string $file): bool
    {
        return is_file($file) && ! \in_array(basename($file), self::GENERATED, true) && preg_match('/^\s*yiggle_hive\s*:|[\'"]yiggle_hive[\'"]/m', (string) file_get_contents($file)) === 1;
    }

    /**
     * @param array<string, mixed> $wanted
     */
    public function apply(array $wanted): CheckResult
    {
        if ($wanted === []) {
            return CheckResult::ok(self::LABEL, 'Forms need none.');
        }
        $missing = self::missing($wanted, $this->current);
        if ($missing === []) {
            return CheckResult::ok(self::LABEL, 'Everything you chose is on already.');
        }
        $file = $this->file();
        if ($file === self::FILE && $this->isAsWritten()) {
            $written = Yaml::parseFile($this->projectDir . '/' . self::FILE);
            $this->write(array_replace_recursive(\is_array($written) && \is_array($written['yiggle_hive'] ?? null) ? $written['yiggle_hive'] : [], $missing));

            return CheckResult::ok(self::LABEL, \sprintf('Added to %s.', self::FILE));
        }
        if ($file !== null) {
            return CheckResult::warning(self::LABEL, \sprintf("%s is yours, so it is not changed. Add to it:\n\n%s", $file, self::yaml($missing)));
        }
        $this->write($missing);

        return CheckResult::ok(self::LABEL, \sprintf('Created %s.', self::FILE));
    }

    /**
     * @return list<string> the modules that are on
     */
    public function modules(): array
    {
        return array_values(array_filter(array_column(Module::cases(), 'value'), fn (string $module): bool => \is_array($this->current[$module] ?? null) && ($this->current[$module]['enabled'] ?? false) === true));
    }

    /**
     * Whether the pages of the bundle have the layout of the site.
     */
    public function hasLayout(): bool
    {
        $theme = $this->current['theme'] ?? null;

        return \is_array($theme) && ($theme['page_template'] ?? null) !== null;
    }

    public function hasHouseStyle(): bool
    {
        $brand = $this->current['brand'] ?? null;

        return \is_array($brand) && ($brand['colors'] ?? []) !== [];
    }

    /**
     * Whether the pages have addresses of the site.
     */
    public function hasAddresses(): bool
    {
        return ($this->current['pages'] ?? []) !== [] || ($this->current['webspace_pages'] ?? []) !== [];
    }

    /**
     * Whether nobody changed the file since: no comment or layout of somebody is lost.
     */
    private function isAsWritten(): bool
    {
        $contents = (string) file_get_contents($this->projectDir . '/' . self::FILE);
        $parsed = Yaml::parse($contents);

        return \is_array($parsed) && $contents === self::HEADER . Yaml::dump($parsed, 10);
    }

    /**
     * @param array<array-key, mixed> $configuration
     */
    private function write(array $configuration): void
    {
        new Filesystem()->dumpFile($this->projectDir . '/' . self::FILE, self::HEADER . self::yaml($configuration));
    }

    /**
     * @param array<array-key, mixed> $wanted
     * @param array<array-key, mixed> $current
     *
     * @return array<array-key, mixed>
     */
    private static function missing(array $wanted, array $current): array
    {
        $missing = [];
        foreach ($wanted as $key => $value) {
            $has = $current[$key] ?? null;
            $left = \is_array($value) && \is_array($has) ? self::missing($value, $has) : $value;
            if ($left !== $has && $left !== []) {
                $missing[$key] = $left;
            }
        }

        return $missing;
    }

    /**
     * @param array<array-key, mixed> $configuration
     */
    private static function yaml(array $configuration): string
    {
        return Yaml::dump([
            'yiggle_hive' => $configuration,
        ], 10);
    }
}
