<?php

declare(strict_types=1);

namespace Yiggle\HiveMyParcel;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\NeedsPartPass;

/**
 * Shipping labels and pick-up points of MyParcel for the shop of Yiggle Hive.
 *
 * @api
 */
final class HiveMyParcelBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hive_myparcel';

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new NeedsPartPass('HiveMyParcelBundle', 'shop'));
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('key')->info('The API key of your shop, from Shop settings > Integration in MyParcel.')->isRequired()->end()
                ->arrayNode('carriers')
                    ->info('Whom you send with: postnl, dhlforyou, dpd or upsstandard. Turn each on in MyParcel too.')
                    ->enumPrototype()->values(array_column(Carrier::cases(), 'value'))->end()
                    ->defaultValue([Carrier::PostNl->value])
                ->end()
                ->integerNode('default_weight')->info('Grams, for a parcel with goods of which the catalogue does not know the weight.')->defaultValue(1000)->min(1)->end()
            ->end();
    }

    /**
     * @param array{key: string, carriers: list<string>, default_weight: int} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('string $key', $config['key'])
            ->bind('int $defaultWeight', $config['default_weight'])
            ->bind('array $carriers', $config['carriers']);
        $services->load('Yiggle\\HiveMyParcel\\', '../src/')
            ->exclude(['../src/HiveMyParcelBundle.php', '../src/Carrier.php', '../src/Way.php', '../src/ShippingCode.php']);
    }
}
