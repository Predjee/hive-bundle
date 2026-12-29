<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;

/*
 * Framework and Sulu configuration shared by every context.
 */
return static function (ContainerBuilder $builder): void {
    $bundlePath = \dirname(__DIR__, 2);
    $assets = \dirname(__DIR__, 4) . '/assets';

    $builder->prependExtensionConfig('framework', [
        'html_sanitizer' => [
            'sanitizers' => [
                'yiggle_hive.admin_html' => [
                    'allow_safe_elements' => true,
                    'allowed_link_schemes' => ['http', 'https', 'mailto', 'tel'],
                    'drop_elements' => ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form'],
                ],
            ],
        ],
    ]);

    $builder->prependExtensionConfig('doctrine', [
        'orm' => [
            'mappings' => [
                'YiggleHiveBundleSharedBrand' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => $bundlePath . '/src/Shared/Domain/Brand',
                    'prefix' => 'Yiggle\Hive\Shared\Domain\Brand',
                ],
                'YiggleHiveBundleSharedMail' => [
                    'is_bundle' => false,
                    'type' => 'attribute',
                    'dir' => $bundlePath . '/src/Shared/Domain/Mail',
                    'prefix' => 'Yiggle\Hive\Shared\Domain\Mail',
                ],
            ],
        ],
    ]);

    // The entities are final, which Doctrine can only load lazily as native lazy objects; DoctrineBundle 3 always
    // uses them, 2.x needs the switch.
    if ($builder->hasExtension('doctrine') && version_compare(InstalledVersions::getVersion('doctrine/doctrine-bundle') ?? '3', '3.0.0', '<')) {
        $builder->prependExtensionConfig('doctrine', [
            'orm' => [
                'enable_native_lazy_objects' => true,
            ],
        ]);
    }

    if (class_exists(\Symfony\Component\AssetMapper\AssetMapper::class)) {
        $builder->prependExtensionConfig('framework', [
            'asset_mapper' => [
                'paths' => [
                    $assets . '/styles' => 'yiggle/hive-bundle',
                    $assets . '/controllers' => 'yiggle/hive-bundle/controllers',
                ],
                // In a Sulu project `assets` also holds the build of the admin, with a node_modules the site has no use
                // for: one import AssetMapper cannot follow there, and no stylesheet of the site loads any more.
                'excluded_patterns' => ['*/assets/admin/*'],
            ],
        ]);
    }

    if ($builder->hasExtension('sulu_admin')) {
        $builder->prependExtensionConfig('sulu_admin', [
            'resources' => [
                BrandAdminKeys::RESOURCE_KEY => [
                    'routes' => [
                        'detail' => 'hive_house_style_detail',
                    ],
                ],
            ],
        ]);
    }
};
