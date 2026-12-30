<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * For a bundle that works with a part of Hive: says which to switch on, instead of naming a class that is not there. A pass, as only then the
 * configuration of both bundles has been read.
 *
 * @api
 */
final readonly class NeedsPartPass implements CompilerPassInterface
{
    /**
     * @param string $bundle such as `HiveSendcloudBundle`
     * @param string $part   its key in `yiggle_hive`, such as `shop`
     */
    public function __construct(
        private string $bundle,
        private string $part,
    ) {
    }

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $enabled = 'yiggle_hive.' . $this->part . '.enabled';
        if (! $container->hasParameter($enabled) || $container->getParameter($enabled) !== true) {
            throw new InvalidConfigurationException(\sprintf('%1$s works with the %2$s of Yiggle Hive, and that is off on this site. Set "%3$s" to true in config/packages/yiggle_hive.yaml, or take %1$s out of config/bundles.php.', $this->bundle, $this->part, $enabled));
        }
    }
}
