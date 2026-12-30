<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\NeedsPartPass;
use Yiggle\HiveDhl\HiveDhlBundle;
use Yiggle\HiveMyParcel\HiveMyParcelBundle;
use Yiggle\HiveSendcloud\HiveSendcloudBundle;
use Yiggle\HiveStripe\HiveStripeBundle;

final class NeedsPartPassTest extends TestCase
{
    /**
     * @param class-string<AbstractBundle> $bundle
     */
    #[TestWith([HiveSendcloudBundle::class, 'shop'])]
    #[TestWith([HiveDhlBundle::class, 'shop'])]
    #[TestWith([HiveMyParcelBundle::class, 'shop'])]
    #[TestWith([HiveStripeBundle::class, 'commerce'])]
    public function testABridgeNamesThePartToSwitchOn(string $bundle, string $part): void
    {
        $container = new ContainerBuilder();
        new $bundle()->build($container);
        $pass = array_find($container->getCompilerPassConfig()->getBeforeOptimizationPasses(), static fn (object $pass): bool => $pass instanceof NeedsPartPass);
        self::assertInstanceOf(NeedsPartPass::class, $pass);

        $container->setParameter('yiggle_hive.' . $part . '.enabled', true);
        $pass->process($container);

        $container->setParameter('yiggle_hive.' . $part . '.enabled', false);
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Set "yiggle_hive.' . $part . '.enabled" to true');
        $pass->process($container);
    }
}
