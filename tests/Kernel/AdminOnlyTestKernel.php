<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * As `bin/console` in a Sulu host: the admin kernel, where the worker runs, without the website routes.
 */
final class AdminOnlyTestKernel extends MinimalTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_admin_only';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-forms/src/Form/UserInterface/Controller/Admin/FormAdminController.php', 'attribute');
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-forms/src/Form/UserInterface/Controller/Admin/FormListAdminController.php', 'attribute');
    }
}
