<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * A font by name. Files are paths under the host's public directory, loaded by the form and registered with dompdf;
 * a font without files relies on what the reader has.
 *
 * @api
 */
final readonly class BrandFont
{
    public const string SYSTEM = 'system';

    public const string MODERN = 'modern';

    public const string CLASSIC = 'classic';

    private const string NAME_PATTERN = '/^[a-z][a-z0-9_-]{0,39}$/D';

    private const string FAMILY_PATTERN = '/^[A-Za-z0-9 -]{1,60}$/D';

    private const string FILE_PATTERN = '#^/[A-Za-z0-9/._-]+\.(ttf|woff2)$#D';

    private function __construct(
        public string $name,
        public string $family,
        public BrandFontFallback $fallback,
        public ?string $regularFile = null,
        public ?string $boldFile = null,
    ) {
    }

    /**
     * The fonts that need no files: the reader's system font, and the two dompdf ships.
     *
     * @return array<string, self>
     */
    public static function builtIn(): array
    {
        return [
            self::SYSTEM => new self(self::SYSTEM, 'system-ui', BrandFontFallback::SansSerif),
            self::MODERN => new self(self::MODERN, 'DejaVu Sans', BrandFontFallback::SansSerif),
            self::CLASSIC => new self(self::CLASSIC, 'DejaVu Serif', BrandFontFallback::Serif),
        ];
    }

    /**
     * A font of the host. Files start with "/" and end in .ttf or .woff2.
     */
    public static function hosted(string $name, string $family, BrandFontFallback $fallback, ?string $regularFile, ?string $boldFile = null): self
    {
        preg_match(self::NAME_PATTERN, $name) === 1 && ! isset(self::builtIn()[$name])
            || throw new InvalidBrand(\sprintf('"%s" is not a font name: lower-case letters, digits, "-" or "_", and not one of %s.', $name, implode(', ', array_keys(self::builtIn()))));
        preg_match(self::FAMILY_PATTERN, $family) === 1
            || throw new InvalidBrand(\sprintf('The family of font "%s" may hold only letters, digits, spaces and dashes.', $name));
        foreach ([$regularFile, $boldFile] as $file) {
            $file === null || preg_match(self::FILE_PATTERN, $file) === 1
                || throw new InvalidBrand(\sprintf('The file "%s" of font "%s" must be a public path like "/fonts/inter.woff2" to a .ttf or .woff2 file.', $file, $name));
        }

        return new self($name, $family, $fallback, $regularFile, $boldFile);
    }

    /**
     * The family with its fallback, for a font-family declaration.
     */
    public function stack(): string
    {
        return $this->name === self::SYSTEM
            ? 'system-ui, -apple-system, "Segoe UI", Roboto, Arial, ' . $this->fallback->value
            : '"' . $this->family . '", ' . $this->fallback->value;
    }

    /**
     * @return list<string>
     */
    public function files(): array
    {
        return array_values(array_filter([$this->regularFile, $this->boldFile], static fn (?string $file): bool => $file !== null));
    }
}
