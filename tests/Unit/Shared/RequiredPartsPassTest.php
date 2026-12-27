<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Yiggle\HiveWooCommerce\RequiredPartsPass;

final class RequiredPartsPassTest extends TestCase
{
    #[TestWith(['shop'])]
    #[TestWith(['picking'])]
    public function testItNamesThePartToSwitchOn(string $part): void
    {
        $container = new ContainerBuilder();
        $container->setParameter(RequiredPartsPass::NEEDS, [$part]);
        $container->setParameter('yiggle_hive.' . $part . '.enabled', true);
        new RequiredPartsPass()->process($container);

        $container->setParameter('yiggle_hive.' . $part . '.enabled', false);
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Set "yiggle_hive.' . $part . '.enabled" to true');
        new RequiredPartsPass()->process($container);
    }
}
