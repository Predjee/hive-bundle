<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Packages;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Slice\Slice;
use Yiggle\Hive\Slice\Slices;

/**
 * Writes every slice as a composer package of its own. The files stay where they are in this repository; a package has the same
 * directories with only its own files in them.
 */
final readonly class PackageBuilder
{
    /**
     * What is in no context: where a package's own files are not found by its name.
     */
    private const array ALSO = [
        'core' => ['src/YiggleHiveBundle.php', 'src/Slice/Slice.php', 'src/Slice/Slices.php', 'config/routes', 'translations', 'assets'],
        'forms' => ['config/skeleton/FieldTypeHandler.tpl.php', 'config/skeleton/FieldTypeHandlerTest.tpl.php', 'config/skeleton/FormKind.tpl.php', 'config/skeleton/OptionSource.tpl.php'],
        'commerce' => ['config/tax', 'config/skeleton/OrderLineSource.tpl.php', 'config/skeleton/PaymentProvider.tpl.php'],
    ];

    /**
     * Symfony writes these in a project; ours are for the docs.
     */
    private const array LEFT_OUT = ['config/reference.php', 'config/schema.json'];

    public function __construct(
        private string $root,
        private PackageManifests $manifests,
    ) {
    }

    /**
     * @return list<string> what was written, by package name
     *
     * @throws \LogicException when a file belongs to no package
     */
    public function build(string $target): array
    {
        $filesystem = new Filesystem();
        $filesystem->remove($target);
        $owned = [];
        $names = [];
        foreach (Slices::installed() as $slice) {
            $files = $this->filesOf($slice);
            $owned = [...$owned, ...$files];
            $name = PackageManifests::nameOf($slice::key());
            $directory = $target . '/' . basename($name);
            foreach ($files as $file) {
                $filesystem->copy($this->root . '/' . $file, $directory . '/' . $file);
            }
            $filesystem->copy($this->root . '/LICENSE', $directory . '/LICENSE');
            $filesystem->dumpFile($directory . '/README.md', $this->manifests->readme($slice));
            $filesystem->dumpFile($directory . '/composer.json', json_encode($this->manifests->composer($slice, array_values(array_filter($files, static fn (string $file): bool => str_ends_with($file, '.php')))), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR) . "\n");
            $names[] = $name;
        }
        $lost = array_values(array_diff($this->filesIn(['src', 'config', 'templates', 'translations', 'assets', 'migrations']), $owned, self::LEFT_OUT));
        if ($lost !== []) {
            throw new \LogicException('In no package: ' . implode(', ', $lost));
        }

        return $names;
    }

    /**
     * @return list<string> relative to the root
     */
    private function filesOf(Slice $slice): array
    {
        $key = $slice::key();
        $paths = ['src/Slice/' . ucfirst($key) . 'Slice.php', 'config/definition/' . $key . '.php', 'migrations/' . $key, ...self::ALSO[$key] ?? []];
        foreach ($slice->contexts() as $context) {
            array_push($paths, 'src/' . ucfirst($context), 'config/services/' . $context . '.php', 'config/prepend/' . $context . '.php', 'templates/' . $context);
        }
        if ($key === 'core') {
            // Released migrations: a site that comes from an earlier version runs them whatever it uses.
            $paths = [...$paths, ...array_map(static fn (string $file): string => 'migrations/' . basename($file), glob($this->root . '/migrations/*.php') ?: [])];
        }

        return $this->filesIn($paths);
    }

    /**
     * @param list<string> $paths files and directories; one that is not there is left out
     *
     * @return list<string>
     */
    private function filesIn(array $paths): array
    {
        $files = array_values(array_filter($paths, fn (string $path): bool => is_file($this->root . '/' . $path)));
        foreach (array_filter($paths, fn (string $path): bool => is_dir($this->root . '/' . $path)) as $directory) {
            foreach (Finder::create()->files()->in($this->root . '/' . $directory)->exclude('node_modules')->sortByName() as $file) {
                $files[] = $directory . '/' . str_replace('\\', '/', $file->getRelativePathname());
            }
        }

        return $files;
    }
}
