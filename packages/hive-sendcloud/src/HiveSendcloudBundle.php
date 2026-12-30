<?php

declare(strict_types=1);

namespace Yiggle\HiveSendcloud;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\NeedsPartPass;

/**
 * @api registered by the host in config/bundles.php
 */
final class HiveSendcloudBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hive_sendcloud';

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new NeedsPartPass('HiveSendcloudBundle', 'shop'));
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('key')->info('The public key of a Sendcloud API integration, from Settings > Integrations.')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('secret')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('webhook_key')->info('The Webhook Signature Key of the integration; null when it has none, then Sendcloud signs with the secret.')->defaultNull()->end()
                ->integerNode('sender_address')->info('The id of a sender address in Sendcloud. Null puts the address of the business settings on the label.')->defaultNull()->end()
                ->integerNode('default_weight')->info('Grams, for a parcel with goods of which the catalogue does not know the weight.')->defaultValue(1000)->min(1)->end()
                ->arrayNode('carriers')->info('Offer only these on a delivery method, such as [postnl, dhl]; empty for every carrier of your account.')->scalarPrototype()->end()->end()
            ->end();
    }

    /**
     * @param array{key: string, secret: string, webhook_key: ?string, sender_address: ?int, default_weight: int, carriers: list<string>} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('string $key', $config['key'])
            ->bind('string $secret', $config['secret'])
            ->bind('string $webhookKey', $config['webhook_key'] ?? $config['secret'])
            ->bind('int $senderAddress', $config['sender_address'])
            ->bind('int $defaultWeight', $config['default_weight'])
            ->bind('array $carriers', $config['carriers']);
        $services->load('Yiggle\\HiveSendcloud\\', '../src/')
            ->exclude(['../src/HiveSendcloudBundle.php', '../src/Client/Answer.php', '../src/ParcelStates.php']);
    }
}
