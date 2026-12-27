<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Packages;

use Yiggle\Hive\Slice\Slice;

/**
 * The composer.json of a package: it requires what its code uses, in the version the whole bundle does.
 */
final readonly class PackageManifests
{
    private const array DESCRIPTIONS = [
        'core' => 'What every part of Yiggle Hive for Sulu 3 stands on: the house style, the admin, the queue, checks and the installer.',
        'forms' => 'Multi-step forms for Sulu 3 with a visual builder, conditions, submissions, mails and webhooks.',
        'commerce' => 'Payments, VAT, discount codes, orders, invoices and refunds for the forms and the shop of Yiggle Hive.',
        'catalog' => 'A product catalogue for Sulu 3: types, variants, categories, stock, import, search and filters.',
        'shop' => 'A shop for Sulu 3 on the catalogue of Yiggle Hive: prices, cart, checkout, delivery, orders and withdrawals.',
        'picking' => 'Order picking for Sulu 3: the goods of several orders in one round, of the shop of Yiggle Hive or of another.',
        'warehouse' => 'A warehouse for Sulu 3: what lies on which shelf, what came in, moved and went out.',
        'crm' => 'Who sent and bought what, on the contacts of Sulu, with groups, notes and consent for mailings.',
        'account' => 'An account for the customers of a Sulu 3 site: their orders, what they sent and their details.',
    ];

    /**
     * @param array<string, mixed>        $root       the composer.json of the bundle
     * @param array<string, list<string>> $namespaces of every installed package
     */
    public function __construct(
        private array $root,
        private array $namespaces,
    ) {
    }

    public static function in(string $directory): self
    {
        $installed = self::read($directory . '/vendor/composer/installed.json')['packages'] ?? [];
        $namespaces = [];
        foreach (\is_array($installed) ? $installed : [] as $package) {
            if (\is_array($package) && \is_string($package['name'] ?? null)) {
                $autoload = \is_array($package['autoload'] ?? null) ? $package['autoload'] : [];
                $namespaces[$package['name']] = array_map(strval(...), array_keys([...self::strings($autoload['psr-4'] ?? []), ...self::strings($autoload['psr-0'] ?? [])]));
            }
        }

        return new self(self::read($directory . '/composer.json'), $namespaces);
    }

    public static function nameOf(string $slice): string
    {
        return 'yiggle/hive-' . $slice;
    }

    /**
     * @param list<string> $sources its PHP files, relative to the root
     *
     * @return array<string, mixed>
     */
    public function composer(Slice $slice, array $sources): array
    {
        $key = $slice::key();
        $isCore = $key === 'core';
        $versions = self::strings($this->root['require'] ?? []);
        $used = $this->usedIn($sources);
        $own = $isCore ? [] : array_map(self::nameOf(...), ['core', ...$slice->needs()]);
        $require = array_filter($versions, fn (string $package): bool => $package === 'php' || \in_array($package, $used, true) || ($isCore && ! $this->isUsedByCode($package)), \ARRAY_FILTER_USE_KEY);
        $suggest = array_filter(self::strings($this->root['suggest'] ?? []), fn (string $package): bool => \in_array($package, $used, true) || ($isCore && ! isset($this->namespaces[$package])), \ARRAY_FILTER_USE_KEY);

        return array_filter([
            'name' => self::nameOf($key),
            'type' => $isCore ? 'symfony-bundle' : 'library',
            'description' => self::DESCRIPTIONS[$key],
            'license' => $this->root['license'] ?? null,
            'homepage' => $this->root['homepage'] ?? null,
            'support' => $this->root['support'] ?? null,
            'autoload' => [
                'psr-4' => [
                    'Yiggle\\Hive\\' => 'src/',
                ],
            ],
            'require' => [...$require, ...array_fill_keys($own, 'self.version')],
            'suggest' => $suggest,
            'conflict' => $isCore ? $this->root['conflict'] ?? null : null,
            'extra' => $isCore ? $this->root['extra'] ?? null : null,
        ]);
    }

    public function readme(Slice $slice): string
    {
        $key = $slice::key();
        $install = $key === 'core' ? '' : \sprintf("\n```bash\ncomposer require %s\n```\n\nThen set `yiggle_hive.%s.enabled` to true, or let `bin/console yiggle:hive:install` do both.\n", self::nameOf($key), $key);

        return \sprintf("# %s\n\n%s\n%s\nOne part of [Yiggle Hive](https://github.com/Predjee/hive-bundle), which has the documentation, the issues and the pull requests. This repository is written from it\nat every release; `yiggle/hive-bundle` is all parts at once.\n", self::nameOf($key), self::DESCRIPTIONS[$key], $install);
    }

    /**
     * @param list<string> $sources
     *
     * @return list<string> packages
     */
    private function usedIn(array $sources): array
    {
        $used = [];
        foreach ($sources as $file) {
            preg_match_all('/(?:^use (?:function )?|(?<![\w\\\\])\\\\)([A-Z]\w*(?:\\\\\w+)+)/m', (string) file_get_contents(\dirname(__DIR__, 3) . '/' . $file), $names);
            foreach (array_unique($names[1]) as $name) {
                $used[$this->packageOf($name) ?? ''] = true;
            }
        }

        return array_map(strval(...), array_keys($used));
    }

    private function packageOf(string $class): ?string
    {
        $found = null;
        $length = 0;
        foreach ($this->namespaces as $package => $prefixes) {
            foreach ($prefixes as $prefix) {
                if (\strlen($prefix) > $length && str_starts_with($class, $prefix)) {
                    [$found, $length] = [$package, \strlen($prefix)];
                }
            }
        }

        return $found;
    }

    /**
     * What only configuration and templates use, or PHP itself, is for the core to bring.
     */
    private function isUsedByCode(string $package): bool
    {
        static $used = null;
        $used ??= $this->usedIn(array_map(static fn (string $file): string => substr($file, \strlen(\dirname(__DIR__, 3)) + 1), self::phpFiles(\dirname(__DIR__, 3) . '/src')));

        return \in_array($package, $used, true);
    }

    /**
     * @return list<string>
     */
    private static function phpFiles(string $directory): array
    {
        $files = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    /**
     * @return array<string, mixed>
     */
    private static function read(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);

        return \is_array($data) ? array_combine(array_map(strval(...), array_keys($data)), $data) : [];
    }

    /**
     * @return array<string, string>
     */
    private static function strings(mixed $data): array
    {
        $strings = [];
        foreach (\is_array($data) ? $data : [] as $key => $value) {
            $strings[(string) $key] = \is_string($value) ? $value : '';
        }

        return $strings;
    }
}
