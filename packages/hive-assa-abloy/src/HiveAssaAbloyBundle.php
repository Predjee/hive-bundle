<?php

declare(strict_types=1);

namespace Yiggle\HiveAssaAbloy;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * Opens speed gates of ASSA ABLOY Entrance Systems.
 *
 * @api registered by the host in config/bundles.php
 */
final class HiveAssaAbloyBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hive_assa_abloy';

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('gates')
                    ->info('By an id of your own that stays the same, as a door keeps it.')
                    ->isRequired()
                    ->requiresAtLeastOneElement()
                    ->useAttributeAsKey('id')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('name')->info('As editors know it, such as Main entrance, left.')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('host')->info('The address of the gate or of a Modbus relay beside it, in the network of this server.')->isRequired()->cannotBeEmpty()->end()
                            ->integerNode('port')->defaultValue(502)->min(1)->max(65535)->end()
                            ->integerNode('unit')->info('The Modbus unit id.')->defaultValue(1)->min(0)->max(255)->end()
                            ->integerNode('coil')->info('The coil that releases one passage, counted from 0. It is in the papers your installer has.')->isRequired()->min(0)->max(65535)->end()
                            ->integerNode('pulse')->info('Milliseconds the coil stays on. 0 when the gate switches it off by itself.')->defaultValue(300)->min(0)->max(2000)->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array{gates: array<string, array{name: string, host: string, port: int, unit: int, coil: int, pulse: int}>} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('array $gates', $config['gates']);
        $services->set(Modbus::class);
        $services->set(AssaAbloy::class);
        $services->set(AssaAbloyCheck::class);
    }
}
