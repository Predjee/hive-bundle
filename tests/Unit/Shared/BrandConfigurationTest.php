<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration\BrandConfiguration;

final class BrandConfigurationTest extends TestCase
{
    public function testNothingSetIsAValidBrand(): void
    {
        self::assertSame([
            'colors' => [],
            'fonts' => [],
            'typography' => [
                'body' => null,
                'heading' => null,
            ],
            'radii' => [],
            'logo' => [
                'path' => null,
                'alt' => '',
            ],
            'tokens' => [],
            'looks' => [],
        ], $this->process([]));
    }

    public function testAHostFontCanBeChosenForTheText(): void
    {
        $config = $this->process([
            'fonts' => [
                'inter' => [
                    'family' => 'Inter',
                    'regular' => '/fonts/inter.woff2',
                ],
            ],
            'typography' => [
                'body' => 'inter',
            ],
        ]);

        self::assertSame('sans-serif', $config['fonts']['inter']['fallback']);
    }

    public function testAWrongValueFailsTheBuildWithTheBrandsMessage(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"#12" is not a colour like "#0f172a".');

        $this->process([
            'colors' => [
                'primary' => '#12',
            ],
        ]);
    }

    public function testATokenCannotEndTheRuleItIsIn(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The token "offer-radius" cannot be "0; } body { display: none".');

        $this->process([
            'looks' => [
                'night_tide' => [
                    'tokens' => [
                        'offer-radius' => '0; } body { display: none',
                    ],
                ],
            ],
        ]);
    }

    public function testANumberIsATokenToo(): void
    {
        self::assertSame([
            'offer-radius' => '0',
        ], $this->process([
            'tokens' => [
                'offer-radius' => 0,
            ],
        ])['tokens']);
    }

    public function testAnUnknownFontNamesTheKnownOnes(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"inter" is not a font; known fonts: system, modern, classic.');

        $this->process([
            'typography' => [
                'heading' => 'inter',
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $brand
     *
     * @return array<string, mixed>
     */
    private function process(array $brand): array
    {
        return new Processor()->process(BrandConfiguration::node()->getNode(true), [$brand]);
    }
}
