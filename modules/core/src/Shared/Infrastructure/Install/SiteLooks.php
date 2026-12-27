<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Install;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;

/**
 * What the site's own files say about its house style, so the installer can propose it.
 *
 * @internal
 */
final readonly class SiteLooks
{
    /**
     * Custom properties and Tailwind or Sass variables that name the main colour, the surest first.
     */
    private const array MAIN_COLOR = ['color-primary', 'primary-color', 'primary', 'color-brand', 'brand-color', 'brand', 'color-primary-600', 'color-primary-500', 'color-accent', 'accent'];

    private const string FONT_FILE = '/^(?<family>[A-Za-z][A-Za-z0-9 _-]*?)[-_ ](?<weight>regular|400|normal|bold|700)\.(?:woff2|ttf)$/i';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    public function color(): ?string
    {
        $found = [];
        foreach ($this->files('assets', ['*.css', '*.scss'], 'node_modules') as $file) {
            preg_match_all('/(?:--|\$)([a-z0-9-]+)\s*:\s*(#(?:[0-9a-f]{6}|[0-9a-f]{3}))\b/i', $file->getContents(), $variables, \PREG_SET_ORDER);
            foreach ($variables as [, $name, $hex]) {
                $found[strtolower($name)] ??= self::sixDigits($hex);
            }
        }
        $name = array_find(self::MAIN_COLOR, static fn (string $name): bool => isset($found[$name]));

        return $name === null ? null : $found[$name];
    }

    /**
     * @return array<string, SiteFont> by name; only those with a regular file
     */
    public function fonts(): array
    {
        $fonts = [];
        foreach ($this->fontFiles() as $family => $weights) {
            $name = strtolower(str_replace(' ', '-', $family));
            if (isset($weights['regular']) && ! isset(BrandFont::builtIn()[$name])) {
                $fonts[$name] = new SiteFont($name, ucwords(str_replace('-', ' ', $family)), $weights['regular'], $weights['bold'] ?? null);
            }
        }

        return $fonts;
    }

    /**
     * @return array<string, array<string, string>> public paths by family and `regular` or `bold`
     */
    private function fontFiles(): array
    {
        $files = [];
        foreach ($this->files('public', ['*.woff2', '*.ttf'], 'bundles') as $file) {
            if (preg_match(self::FONT_FILE, $file->getFilename(), $parts) === 1) {
                $weight = \in_array(strtolower($parts['weight']), ['bold', '700'], true) ? 'bold' : 'regular';
                $files[trim(str_replace('_', ' ', $parts['family']))][$weight] ??= self::publicPath($file);
            }
        }

        return $files;
    }

    private static function publicPath(SplFileInfo $file): string
    {
        return '/' . str_replace('\\', '/', $file->getRelativePathname());
    }

    /**
     * @return string|null a public path, such as `/images/logo.svg`
     */
    public function logo(): ?string
    {
        foreach ($this->files('public', ['logo.svg', 'logo.png', 'logo-*.svg', 'logo-*.png'], 'bundles') as $file) {
            return self::publicPath($file);
        }

        return null;
    }

    public function has(string $publicPath): bool
    {
        return str_starts_with($publicPath, '/') && is_file($this->projectDir . '/public' . $publicPath);
    }

    /**
     * @param list<string> $names
     *
     * @return iterable<SplFileInfo>
     */
    private function files(string $directory, array $names, string $without): iterable
    {
        $path = $this->projectDir . '/' . $directory;

        return ! is_dir($path) ? [] : new Finder()->files()->in($path)->name($names)->exclude([$without, 'build', 'admin', 'uploads'])->depth('< 6')->sortByName();
    }

    private static function sixDigits(string $hex): string
    {
        $digits = strtolower(substr($hex, 1));

        return '#' . (\strlen($digits) === 3 ? $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2] : $digits);
    }
}
