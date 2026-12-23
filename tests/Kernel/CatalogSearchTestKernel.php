<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use CmsIg\Seal\Integration\Symfony\SealBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The catalogue searched through SEAL on Loupe, the adapter shared hosting runs; its index lives in a fresh temporary
 * directory per test run.
 */
final class CatalogSearchTestKernel extends CatalogTestKernel
{
    public const string INDEX_DIR = '/hive_bundle/catalog_loupe/';

    #[\Override]
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();
        yield new SealBundle();
    }

    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_search';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);

        $container->loadFromExtension('cmsig_seal', [
            'engines' => [
                'default' => [
                    'adapter' => 'loupe://' . sys_get_temp_dir() . self::INDEX_DIR,
                ],
            ],
        ]);
    }
}
