<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Brand;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandFontFallback;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

/**
 * What `yiggle_hive.brand` sets, and the fonts an editor can choose from: the built-in ones and the host's. Parsing
 * happens in the constructor, so the configuration tree builds one to fail the container build on a wrong value.
 *
 * @phpstan-type FontConfig array{family: string, fallback: string, regular: string|null, bold: string|null}
 * @phpstan-type BrandPart array{colors: array<string, string>, typography: array{body: string|null, heading: string|null}, radii: array<string, int>, logo: array{path: string|null, alt: string}, tokens?: array<string, string>}
 * @phpstan-type LookConfig array{label: string|null, colors: array<string, string>, typography: array{body: string|null, heading: string|null}, radii: array<string, int>, logo: array{path: string|null, alt: string}, tokens: array<string, string>}
 * @phpstan-type BrandConfig array{colors: array<string, string>, fonts: array<string, FontConfig>, typography: array{body: string|null, heading: string|null}, radii: array<string, int>, logo: array{path: string|null, alt: string}, tokens?: array<string, string>, looks?: array<string, LookConfig>}
 *
 * @internal
 */
final readonly class ConfiguredBrand
{
    public const string PARAMETER = 'yiggle_hive.brand';

    /**
     * @var array<string, BrandFont>
     */
    private array $fonts;

    private BrandOverrides $overrides;

    /**
     * @var array<string, BrandOverrides>
     */
    private array $looks;

    /**
     * @var array<string, string>
     */
    private array $lookLabels;

    /**
     * @param BrandConfig $config
     */
    public function __construct(
        #[Autowire(param: self::PARAMETER)]
        array $config,
    ) {
        $hosted = [];
        foreach ($config['fonts'] as $name => $font) {
            $fallback = BrandFontFallback::tryFrom($font['fallback'])
                ?? throw new InvalidBrand(\sprintf('The fallback of font "%s" must be sans-serif, serif or monospace.', $name));
            $hosted[$name] = BrandFont::hosted($name, $font['family'], $fallback, $font['regular'], $font['bold']);
        }
        $this->fonts = [...BrandFont::builtIn(), ...$hosted];

        $this->overrides = $this->part($config);
        $this->looks = array_map($this->part(...), $config['looks'] ?? []);
        $labels = [];
        foreach ($config['looks'] ?? [] as $name => $look) {
            $labels[$name] = $look['label'] ?? ucfirst(str_replace(['_', '-'], ' ', $name));
        }
        $this->lookLabels = $labels;
    }

    public function overrides(): BrandOverrides
    {
        return $this->overrides;
    }

    /**
     * Nothing for a look that is gone from the configuration.
     */
    public function look(?string $name): BrandOverrides
    {
        return $this->looks[$name ?? ''] ?? BrandOverrides::none();
    }

    /**
     * @return array<string, string> what an editor reads, by name
     */
    public function looks(): array
    {
        return $this->lookLabels;
    }

    /**
     * @return array<string, BrandFont>
     */
    public function fonts(): array
    {
        return $this->fonts;
    }

    public function font(string $name): BrandFont
    {
        return $this->fonts[$name]
            ?? throw new InvalidBrand(\sprintf('"%s" is not a font; known fonts: %s.', $name, implode(', ', array_keys($this->fonts))));
    }

    /**
     * @param BrandPart $config
     */
    private function part(array $config): BrandOverrides
    {
        $logo = $config['logo']['path'];

        return new BrandOverrides(
            array_map(BrandColor::fromHex(...), $config['colors']),
            $this->optionalFont($config['typography']['body']),
            $this->optionalFont($config['typography']['heading']),
            $config['radii'],
            $logo === null ? null : BrandLogo::fromPath($logo, $config['logo']['alt']),
            $config['tokens'] ?? [],
        );
    }

    private function optionalFont(?string $name): ?BrandFont
    {
        return $name === null ? null : $this->font($name);
    }
}
