<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandFontFallback;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;
use Yiggle\Hive\Shared\Domain\Brand\InvalidBrand;

/**
 * `yiggle_hive.brand`: the developer's house style. Validated by building a ConfiguredBrand, so the rules live in
 * one place.
 *
 * @phpstan-import-type BrandConfig from ConfiguredBrand
 *
 * @internal
 */
final class BrandConfiguration
{
    private function __construct()
    {
    }

    public static function node(): ArrayNodeDefinition
    {
        $node = self::root('brand')
            ->info('House style of the form, its mails and its invoices; editors can change it on the House style screen. See docs/developer/extending/brand.md.')
            ->addDefaultsIfNotSet();
        $node->children()
            ->append(self::colors())
            ->append(self::fonts())
            ->append(self::typography())
            ->append(self::radii())
            ->append(self::logo())
            ->append(self::tokens())
            ->append(self::looks());
        $node->validate()->always(self::validated(...));

        return $node;
    }

    /**
     * @param array<mixed> $brand
     *
     * @return array<mixed>
     */
    private static function validated(array $brand): array
    {
        // The tree gives this shape; validation runs after normalisation.
        /** @var BrandConfig $brand */
        try {
            new ConfiguredBrand($brand);
        } catch (InvalidBrand $invalid) {
            throw new \InvalidArgumentException($invalid->getMessage(), 0, $invalid);
        }

        return $brand;
    }

    private static function colors(): ArrayNodeDefinition
    {
        $node = self::root('colors')
            ->info('Hex colours by role: ' . implode(', ', array_column(BrandColorRole::cases(), 'value')) . '.')
            ->example([
                'primary' => '#2563eb',
                'on_primary' => '#ffffff',
            ])
            ->useAttributeAsKey('role')
            ->normalizeKeys(false);
        $node->scalarPrototype();

        return $node;
    }

    private static function fonts(): ArrayNodeDefinition
    {
        $node = self::root('fonts')
            ->info('Fonts of the host, by name. Files are public paths to .woff2 or .ttf; the form loads them and the invoice embeds them.')
            ->example([
                'inter' => [
                    'family' => 'Inter',
                    'regular' => '/fonts/inter.woff2',
                    'bold' => '/fonts/inter-bold.woff2',
                ],
            ])
            ->useAttributeAsKey('name')
            ->normalizeKeys(false);
        $node->arrayPrototype()->children()
            ->scalarNode('family')->info('The font-family name in the files.')->isRequired()->cannotBeEmpty()->end()
            ->enumNode('fallback')->info('Generic family when the font does not load.')
            ->values(array_column(BrandFontFallback::cases(), 'value'))->defaultValue(BrandFontFallback::SansSerif->value)->end()
            ->scalarNode('regular')->info('Public path of the regular weight.')->defaultNull()->end()
            ->scalarNode('bold')->info('Public path of the bold weight.')->defaultNull()->end();

        return $node;
    }

    private static function typography(): ArrayNodeDefinition
    {
        $fonts = implode(', ', array_keys(BrandFont::builtIn())) . ' or one under "fonts"';
        $node = self::root('typography')->addDefaultsIfNotSet();
        $node->children()
            ->scalarNode('body')->info('Font of the text: ' . $fonts . '. Null keeps the default.')->defaultNull()->end()
            ->scalarNode('heading')->info('Font of the headings: ' . $fonts . '. Null keeps the default.')->defaultNull()->end();

        return $node;
    }

    private static function radii(): ArrayNodeDefinition
    {
        $node = self::root('radii')
            ->info('Corner radii in whole pixels (0-' . BrandRadius::MAX_PIXELS . '): ' . implode(', ', array_column(BrandRadius::cases(), 'value')) . '.')
            ->useAttributeAsKey('radius');
        $node->integerPrototype();

        return $node;
    }

    private static function logo(): ArrayNodeDefinition
    {
        $node = self::root('logo')->addDefaultsIfNotSet();
        $node->children()
            ->scalarNode('path')->info('Logo of mails and invoices: a path from the site root or an https URL. Null shows none.')
            ->example('/images/logo.svg')->defaultNull()->end()
            ->scalarNode('alt')->info('Text read out instead of the logo.')->defaultValue('')->end();

        return $node;
    }

    private static function tokens(): ArrayNodeDefinition
    {
        $node = self::root('tokens')
            ->info('Any other property of the stylesheet, without "--hive-"; docs/user/styling.md lists them.')
            ->example([
                'offer-radius' => '0',
            ])
            ->useAttributeAsKey('token')
            ->normalizeKeys(false);
        $node->scalarPrototype()->validate()->always(static fn (mixed $value): string => \is_scalar($value) ? (string) $value : '');

        return $node;
    }

    private static function looks(): ArrayNodeDefinition
    {
        $node = self::root('looks')
            ->info('Looks of their own for some forms, such as one per event. Editors choose one under Appearance; the form, its tickets and its mails wear it.')
            ->example([
                'night_tide' => [
                    'label' => 'Night Tide',
                    'colors' => [
                        'primary' => '#d7ff3e',
                    ],
                ],
            ])
            ->useAttributeAsKey('name')
            ->normalizeKeys(false);
        $node->arrayPrototype()->children()
            ->scalarNode('label')->info('What editors read. Null makes it from the name.')->defaultNull()->end()
            ->append(self::colors())
            ->append(self::typography())
            ->append(self::radii())
            ->append(self::logo())
            ->append(self::tokens());

        return $node;
    }

    private static function root(string $name): ArrayNodeDefinition
    {
        $node = new TreeBuilder($name)->getRootNode();
        \assert($node instanceof ArrayNodeDefinition);

        return $node;
    }
}
