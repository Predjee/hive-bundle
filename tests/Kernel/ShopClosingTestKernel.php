<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Shop\Infrastructure\Check\SellingStoppedCheck;

/**
 * The shop while another one takes over.
 */
final class ShopClosingTestKernel extends ShopTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_closing';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->setAlias('test.selling_stopped_check', SellingStoppedCheck::class)->setPublic(true);
        $container->loadFromExtension($this->configurationKey(), [
            'shop' => [
                'selling' => false,
            ],
        ]);
    }

    #[\Override]
    protected function sells(): bool
    {
        return false;
    }
}
