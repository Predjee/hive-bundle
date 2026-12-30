<?php

declare(strict_types=1);

namespace Yiggle\HiveDhl;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\NeedsPartPass;

/**
 * Shipping and return labels of DHL Paket for the shop of Yiggle Hive.
 *
 * @api
 */
final class HiveDhlBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hive_dhl';

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new NeedsPartPass('HiveDhlBundle', 'shop'));
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('key')->info('The API key of an app with Parcel DE Shipping and Parcel DE Returns, from developer.dhl.com.')->isRequired()->end()
                ->booleanNode('sandbox')->info('True makes labels that are not real, with the test account of DHL. Only the key is needed then.')->defaultFalse()->end()
                ->scalarNode('username')->info('A system user of the business customer portal.')->defaultValue('')->end()
                ->scalarNode('password')->defaultValue('')->end()
                ->scalarNode('account_number')->info('The first ten digits of your billing numbers (EKP).')->defaultValue('')->end()
                ->arrayNode('products')
                    ->info('What your contract has, with the last two characters of its billing number. V01PAK is DHL Paket, V53WPAK Paket International, V62KP Kleinpaket and V54EPAK Europaket.')
                    ->useAttributeAsKey('code')
                    ->scalarPrototype()->end()
                    ->defaultValue([
                        Product::Paket->value => '01',
                        Product::International->value => '01',
                    ])
                    ->validate()
                        ->ifTrue(static fn (array $products): bool => array_diff(array_map(strval(...), array_keys($products)), array_column(Product::cases(), 'value')) !== [])
                        ->thenInvalid('hive_dhl.products knows ' . implode(', ', array_column(Product::cases(), 'value')) . '.')
                    ->end()
                ->end()
                ->arrayNode('return_receivers')
                    ->info('The receiver id for each country customers send back from, from the return settings in the business customer portal, such as {DE: deu}. Empty makes no return labels.')
                    ->useAttributeAsKey('country')
                    ->scalarPrototype()->end()
                ->end()
                ->integerNode('default_weight')->info('Grams, for a parcel with goods of which the catalogue does not know the weight.')->defaultValue(1000)->min(1)->end()
                ->scalarNode('label_format')->info('The paper, such as 910-300-700 (a label of 105 x 205 mm) or A4.')->defaultValue('910-300-700')->cannotBeEmpty()->end()
            ->end();
    }

    /**
     * @param array{key: string, sandbox: bool, username: string, password: string, account_number: string, products: array<string, string>, return_receivers: array<string, string>, default_weight: int, label_format: string} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('int $defaultWeight', $config['default_weight'])
            ->bind('string $labelFormat', $config['label_format']);
        $services->load('Yiggle\\HiveDhl\\', '../src/')
            ->exclude(['../src/HiveDhlBundle.php', '../src/Product.php']);
        $services->set(Account::class)
            ->factory([Account::class, 'of'])
            ->args([$config['key'], $config['sandbox'], $config['username'], $config['password'], $config['account_number'], $config['products'], $config['return_receivers']]);
    }
}
