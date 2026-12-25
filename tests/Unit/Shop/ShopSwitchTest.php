<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\SuluAdminBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\Hive\YiggleHiveBundle;

final class ShopSwitchTest extends TestCase
{
    public function testOffByDefaultNoShopServiceIsRegistered(): void
    {
        $builder = $this->load([]);

        self::assertFalse($builder->getParameter('yiggle_hive.shop.enabled'));
        self::assertSame([], array_filter(array_keys($builder->getDefinitions()), static fn (string $id): bool => str_starts_with($id, 'Yiggle\Hive\Shop\\')));
    }

    public function testItIsOnWithTheCatalogueAndCommerce(): void
    {
        self::assertTrue($this->load(['catalog', 'commerce', 'shop'])->getParameter('yiggle_hive.shop.enabled'));
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function incomplete(): iterable
    {
        yield 'no catalogue' => [['commerce', 'shop'], 'Set "catalog.enabled" to true'];
        yield 'no commerce' => [['catalog', 'shop'], 'Set "commerce.enabled" to true'];
        yield 'neither' => [['shop'], 'Set "catalog.enabled" and "commerce.enabled" to true'];
    }

    /**
     * @param list<string> $on
     */
    #[DataProvider('incomplete')]
    public function testItSaysWhatItNeeds(array $on, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        $this->load($on);
    }

    /**
     * @param list<string> $on
     */
    private function load(array $on): ContainerBuilder
    {
        $builder = new ContainerBuilder();
        foreach ([
            'debug' => false,
            'environment' => 'prod',
            'build_dir' => sys_get_temp_dir(),
            'project_dir' => \dirname(__DIR__, 3),
            'bundles' => [
                'SuluAdminBundle' => SuluAdminBundle::class,
            ],
            'bundles_metadata' => [],
        ] as $name => $value) {
            $builder->setParameter('kernel.' . $name, $value);
        }
        $extension = new YiggleHiveBundle()->getContainerExtension();
        self::assertNotNull($extension);
        $extension->load([array_fill_keys($on, [
            'enabled' => true,
        ])], $builder);

        return $builder;
    }
}
