<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\Tests\Support\Migration\MigrationDatabase;
use Yiggle\Hive\Ticket\Application\Door\Door;
use Yiggle\Hive\Ticket\Application\Door\DoorList;
use Yiggle\Hive\Ticket\Application\Door\DoorTill;
use Yiggle\Hive\Ticket\Application\TicketMaker;
use Yiggle\Hive\Ticket\Application\Times\OtherTime;
use Yiggle\Hive\Ticket\Domain\Repository\NewsRepositoryInterface;

/**
 * Tickets on MySQL, for their concurrency tests.
 */
final class MySqlTicketTestKernel extends TicketTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_mysql';
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $container->setAlias('test.door', Door::class)->setPublic(true);
        $container->setAlias('test.maker', TicketMaker::class)->setPublic(true);
        $container->setAlias('test.news', NewsRepositoryInterface::class)->setPublic(true);
        $container->setAlias('test.other_time', OtherTime::class)->setPublic(true);
        $container->setAlias('test.list', DoorList::class)->setPublic(true);
        $container->setAlias('test.till', DoorTill::class)->setPublic(true);
        $container->loadFromExtension('doctrine', [
            'dbal' => [
                'url' => '%env(' . MigrationDatabase::ENV . ')%',
            ],
        ]);
    }
}
