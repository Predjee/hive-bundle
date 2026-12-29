<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Application\Brand;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Brand\BrandProviderInterface;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandColor;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandDefaults;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandOverrides;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;
use Yiggle\Hive\Tests\Support\Shared\InMemoryHouseStyleRepository;

final class BrandResolverTest extends TestCase
{
    public function testWithoutSourcesTheBrandIsTheDefaults(): void
    {
        self::assertEquals(BrandDefaults::brand(), $this->resolver()->resolve(new BrandContext(BrandChannel::Form)));
    }

    public function testConfigurationThenProvidersByPriorityThenTheForm(): void
    {
        $resolver = $this->resolver(
            [
                'primary' => '#111111',
                'text' => '#111111',
                'muted' => '#111111',
            ],
            // Highest priority first, as the container hands them over.
            $this->provider([
                'text' => '#333333',
            ]),
            $this->provider([
                'text' => '#222222',
                'muted' => '#222222',
            ]),
        );
        $form = new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex('#444444'),
            'muted' => BrandColor::fromHex('#444444'),
        ]);

        $brand = $resolver->resolve(new BrandContext(BrandChannel::Mail, formBrand: $form));

        self::assertSame('#444444', $brand->colors->get(BrandColorRole::Primary)->hex);
        self::assertSame('#333333', $brand->colors->get(BrandColorRole::Text)->hex);
        self::assertSame('#222222', $brand->colors->get(BrandColorRole::Muted)->hex, 'a form sets only its primary colour');
    }

    public function testTheHouseStyleComesAfterTheProvidersAndBeforeTheForm(): void
    {
        $houseStyle = new HouseStyle();
        $houseStyle->restyle(new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex('#555555'),
            'text' => BrandColor::fromHex('#555555'),
        ], headingFont: BrandFont::builtIn()[BrandFont::CLASSIC]));
        $resolver = $this->resolverWith($houseStyle, [], $this->provider([
            'text' => '#222222',
            'muted' => '#222222',
        ]));
        $form = new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex('#444444'),
        ]);

        $brand = $resolver->resolve(new BrandContext(BrandChannel::Form, formBrand: $form));
        $invoice = $resolver->resolve(new BrandContext(BrandChannel::Invoice, formBrand: $form));

        self::assertSame('#555555', $brand->colors->get(BrandColorRole::Text)->hex);
        self::assertSame('#222222', $brand->colors->get(BrandColorRole::Muted)->hex);
        self::assertSame('#444444', $brand->colors->get(BrandColorRole::Primary)->hex);
        self::assertSame('#555555', $invoice->colors->get(BrandColorRole::Primary)->hex);
        self::assertSame(BrandFont::CLASSIC, $brand->typography->heading->name);
        self::assertSame('#222222', $resolver->beneathTheHouseStyle(new BrandContext(BrandChannel::Form))->colors->get(BrandColorRole::Text)->hex);
    }

    public function testALookComesOverTheHouseStyleAndBeneathTheFormsOwnColour(): void
    {
        $look = [
            'night_tide' => [
                'label' => null,
                ...$this->config([
                    'primary' => '#d7ff3e',
                    'background' => '#0b0a12',
                ]),
                'tokens' => [
                    'offer-radius' => '0',
                ],
            ],
        ];
        $configured = new ConfiguredBrand([
            ...$this->config(),
            'tokens' => [
                'offer-radius' => '4px',
                'offer-gap' => '8px',
            ],
            'looks' => $look,
        ]);
        $resolver = new BrandResolver($configured, new InMemoryHouseStyleRepository());
        $own = new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex('#444444'),
        ]);

        $brand = $resolver->resolve(new BrandContext(BrandChannel::Form, formBrand: $own, look: 'night_tide'));

        self::assertSame('#444444', $brand->colors->get(BrandColorRole::Primary)->hex);
        self::assertSame('#0b0a12', $brand->colors->get(BrandColorRole::Background)->hex);
        self::assertSame([
            'offer-radius' => '0',
            'offer-gap' => '8px',
        ], $brand->tokens);
        self::assertSame([
            'night_tide' => 'Night tide',
        ], $configured->looks());
        self::assertSame(BrandDefaults::COLORS['background'], $resolver->resolve(new BrandContext(BrandChannel::Form, look: 'gone'))->colors->get(BrandColorRole::Background)->hex);
    }

    public function testAnInvoiceSkipsWhatTheFormSet(): void
    {
        $form = new BrandOverrides(colors: [
            'primary' => BrandColor::fromHex('#444444'),
        ]);

        $brand = $this->resolver()->resolve(new BrandContext(BrandChannel::Invoice, formBrand: $form));

        self::assertSame(BrandDefaults::COLORS['primary'], $brand->colors->get(BrandColorRole::Primary)->hex);
    }

    public function testConfiguredFontsJoinTheBuiltInOnes(): void
    {
        $configured = new ConfiguredBrand($this->config(fonts: [
            'inter' => [
                'family' => 'Inter',
                'fallback' => 'sans-serif',
                'regular' => '/fonts/inter.woff2',
                'bold' => null,
            ],
        ], body: 'inter'));

        self::assertSame([BrandFont::SYSTEM, BrandFont::MODERN, BrandFont::CLASSIC, 'inter'], array_keys($configured->fonts()));
        self::assertSame('Inter', $configured->overrides()->bodyFont?->family);
    }

    /**
     * @param array<string, string> $colors
     */
    private function resolver(array $colors = [], BrandProviderInterface ...$providers): BrandResolver
    {
        return $this->resolverWith(null, $colors, ...$providers);
    }

    /**
     * @param array<string, string> $colors
     */
    private function resolverWith(?HouseStyle $houseStyle, array $colors = [], BrandProviderInterface ...$providers): BrandResolver
    {
        return new BrandResolver(new ConfiguredBrand($this->config($colors)), new InMemoryHouseStyleRepository($houseStyle), $providers);
    }

    /**
     * @param array<string, string> $colors
     */
    private function provider(array $colors): BrandProviderInterface
    {
        return new readonly class(new BrandOverrides(array_map(BrandColor::fromHex(...), $colors))) implements BrandProviderInterface {
            public function __construct(
                private BrandOverrides $overrides,
            ) {
            }

            public function overrides(BrandContext $context): BrandOverrides
            {
                return $this->overrides;
            }
        };
    }

    /**
     * @param array<string, string> $colors
     * @param array<string, array{family: string, fallback: string, regular: string|null, bold: string|null}> $fonts
     *
     * @return array{colors: array<string, string>, fonts: array<string, array{family: string, fallback: string, regular: string|null, bold: string|null}>, typography: array{body: string|null, heading: string|null}, radii: array<string, int>, logo: array{path: string|null, alt: string}}
     */
    private function config(array $colors = [], array $fonts = [], ?string $body = null): array
    {
        return [
            'colors' => $colors,
            'fonts' => $fonts,
            'typography' => [
                'body' => $body,
                'heading' => null,
            ],
            'radii' => [],
            'logo' => [
                'path' => null,
                'alt' => '',
            ],
        ];
    }
}
