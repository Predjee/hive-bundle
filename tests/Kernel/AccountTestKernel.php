<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Yiggle\Hive\Account\Infrastructure\Sulu\Audience\ContactGroupRule;
use Yiggle\Hive\Account\Infrastructure\Sulu\Audience\LoggedInRule;
use Yiggle\Hive\Account\Infrastructure\Sulu\Settings\ShownInAccountSection;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;

/**
 * The shop with contacts who log in.
 */
final class AccountTestKernel extends CrmTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_account';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-account/src/Account/UserInterface/Controller/Website/', 'attribute');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->register(ShownInAccountSection::class)->setAutowired(true)->setPublic(true)->addTag(FormSettingsSectionInterface::class);
        foreach ([LoggedInRule::class, ContactGroupRule::class] as $rule) {
            $container->register($rule)->setAutowired(true)->setPublic(true);
        }
        $container->loadFromExtension($this->configurationKey(), [
            'account' => [
                'enabled' => true,
            ],
        ]);
    }
}
