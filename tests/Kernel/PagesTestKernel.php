<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\SitePlacesInterface;
use Yiggle\Hive\Tests\Support\Shared\FixedPlaces;

/**
 * A shop on two websites that gives its pages addresses of their own.
 */
final class PagesTestKernel extends ShopTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_pages';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->loadFromExtension('yiggle_hive', [
            'pages' => [
                'cart' => [
                    'en' => '/basket',
                    'nl' => '/winkelwagen',
                ],
                'wish-list' => '/later',
                'review' => [
                    'nl' => '/beoordeling',
                ],
            ],
            'webspace_pages' => [
                'tea' => [
                    'cart' => [
                        'nl' => '/theemand',
                    ],
                ],
            ],
        ]);
        $container->register(SitePlacesInterface::class, FixedPlaces::class)->setPublic(true);
    }
}
