<?php

declare(strict_types=1);

namespace Yiggle\HiveStripe;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Compiler\NeedsPartPass;

/**
 * @api registered by the host in config/bundles.php
 */
final class HiveStripeBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hive_stripe';

    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new NeedsPartPass('HiveStripeBundle', 'commerce'));
    }

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('key')->info('The secret key of your Stripe account, or a restricted one that may write Checkout Sessions and Refunds and read Charges, Disputes and PaymentIntents. sk_test_ locally, sk_live_ in production.')->isRequired()->end()
                ->scalarNode('webhook_secret')->info('The signing secret (whsec_…) of the webhook endpoint. Without it a call is taken as a hint only, as the status is always asked at Stripe.')->defaultNull()->end()
            ->end();
    }

    /**
     * @param array{key: string, webhook_secret: ?string} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();
        $services->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('string $key', $config['key'])
            ->bind('string $webhookSecret', $config['webhook_secret'] ?? '');
        $services->load('Yiggle\\HiveStripe\\', '../src/')
            ->exclude(['../src/HiveStripeBundle.php', '../src/Client/StripeRefusal.php', '../src/StripeAmount.php', '../src/SessionStatus.php']);
    }
}
