<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\YiggleHiveBundle;

/**
 * A project with some of the slices, and of the bundle's code only theirs.
 */
final class SliceTestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * What Sulu gives in a real project.
     */
    private const array FROM_SULU = [InvoiceLogoSourceInterface::class, PeopleInterface::class];

    /**
     * @param list<string> $slices without the core, which is always there
     * @param list<string> $off    installed and switched off
     */
    public function __construct(
        private readonly array $slices,
        private readonly array $off = [],
    ) {
        parent::__construct('test', false);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new DoctrineBundle();
        yield new DoctrineMigrationsBundle();
        yield new YiggleHiveBundle();
    }

    #[\Override]
    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/hive_bundle/cache/slices_' . implode('_', $this->slices) . ($this->off === [] ? '' : '_without_' . implode('_', $this->off));
    }

    #[\Override]
    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/hive_bundle/logs_slices';
    }

    protected function configureContainer(ContainerBuilder $container): void
    {
        $container->loadFromExtension('framework', [
            'secret' => 'test',
            'test' => true,
            'mailer' => [
                'dsn' => 'null://null',
            ],
        ]);
        $container->loadFromExtension('doctrine', [
            'dbal' => [
                'url' => 'sqlite:///:memory:',
            ],
        ]);
        $container->loadFromExtension('yiggle_hive', array_fill_keys($this->slices, [
            'enabled' => true,
        ]) + array_fill_keys($this->off, [
            'enabled' => false,
        ]));
        foreach (array_filter(self::FROM_SULU, interface_exists(...)) as $port) {
            $container->register($port, $port)->setSynthetic(true)->setPublic(true);
        }
    }
}
