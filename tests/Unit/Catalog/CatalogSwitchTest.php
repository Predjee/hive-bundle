<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\SuluAdminBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogAdmin;
use Yiggle\Hive\YiggleHiveBundle;

final class CatalogSwitchTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private const string SWITCH = "/\\['catalog'\\]\\['enabled'\\]|catalog\\.enabled'/";

    public function testOnlyTheCatalogServiceFileReadsTheSwitch(): void
    {
        $root = (string) realpath(self::ROOT);
        $readers = [];
        foreach (new Finder()->files()->name('*.php')->in([$root . '/src', $root . '/config']) as $file) {
            if (preg_match(self::SWITCH, $file->getContents()) === 1) {
                $readers[] = substr($file->getRealPath(), \strlen($root) + 1);
            }
        }

        self::assertSame(['config/services/catalog.php'], $readers);
    }

    public function testSwitchedOffNoCatalogServiceIsRegistered(): void
    {
        $builder = $this->load([]);

        self::assertFalse($builder->getParameter('yiggle_hive.catalog.enabled'));
        self::assertSame([], $this->catalogServices($builder));
    }

    public function testSwitchedOnTheCatalogAdminIsRegistered(): void
    {
        $builder = $this->load([
            'catalog' => [
                'enabled' => true,
            ],
        ]);

        self::assertTrue($builder->getParameter('yiggle_hive.catalog.enabled'));
        self::assertContains(CatalogAdmin::class, $this->catalogServices($builder));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        $builder->setParameter('kernel.debug', false);
        $builder->setParameter('kernel.environment', 'prod');
        $builder->setParameter('kernel.build_dir', sys_get_temp_dir());
        $builder->setParameter('kernel.project_dir', \dirname(__DIR__, 3));
        $builder->setParameter('kernel.bundles', [
            'SuluAdminBundle' => SuluAdminBundle::class,
        ]);
        $builder->setParameter('kernel.bundles_metadata', []);

        $extension = new YiggleHiveBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([$config], $builder);

        return $builder;
    }

    /**
     * @return list<string>
     */
    private function catalogServices(ContainerBuilder $builder): array
    {
        return array_values(array_filter(
            array_keys($builder->getDefinitions()),
            static fn (string $id): bool => str_starts_with($id, 'Yiggle\Hive\Catalog\\'),
        ));
    }
}
