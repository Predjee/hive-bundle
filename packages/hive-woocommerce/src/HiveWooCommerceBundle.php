<?php

declare(strict_types=1);

namespace Yiggle\HiveWooCommerce;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Yiggle\Hive\Picking\Application\Orders\OrdersToPickInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;

/**
 * @api registered by the host in config/bundles.php
 */
final class HiveWooCommerceBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hive_woocommerce';

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
            ->scalarNode('url')->info('The address of the WordPress site, with https.')->isRequired()->cannotBeEmpty()->end()
            ->scalarNode('key')->info('A REST API key with read and write, from WooCommerce > Settings > Advanced > REST API.')->isRequired()->cannotBeEmpty()->end()
            ->scalarNode('secret')->isRequired()->cannotBeEmpty()->end()
            ->scalarNode('webhook_secret')->info('The secret of the webhooks for changed orders and products; null when there are none.')->defaultNull()->end()
            ->booleanNode('orders')->info('Whether WooCommerce gets the orders.')->defaultTrue()->end()
            ->booleanNode('stock')->info('Whether WooCommerce counts the stock.')->defaultTrue()->end()
            ->booleanNode('prices')->info('Whether WooCommerce sets the prices.')->defaultFalse()->end()
            ->booleanNode('picking')->info('Whether orders customers place in WooCommerce are picked in Hive.')->defaultFalse()->end()
            ->end();
    }

    /**
     * @param array{url: string, key: string, secret: string, webhook_secret: ?string, orders: bool, stock: bool, prices: bool, picking: bool} $config
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        self::requireParts($config['orders'] || $config['stock'] || $config['prices'], $config['picking']);
        $services = $container->services();
        $services->defaults()
            ->autowire()
            ->autoconfigure()
            ->bind('string $url', rtrim($config['url'], '/'))
            ->bind('string $key', $config['key'])
            ->bind('string $secret', $config['secret'])
            ->bind('string $webhookSecret', $config['webhook_secret'])
            ->bind('bool $readsStock', $config['stock'])
            ->bind('bool $readsPrices', $config['prices']);
        $services->load('Yiggle\\HiveWooCommerce\\', '../src/')
            // Each needs the part of Hive it works with, and a site need not have all of them.
            ->exclude(array_keys(array_filter([
                '../src/HiveWooCommerceBundle.php' => true,
                '../src/Client/WooCommerceRefusal.php' => true,
                '../src/Feed/ReadWooCommerce.php' => true,
                '../src/Order/' => ! $config['orders'],
                '../src/Feed/WooCommerceTasks.php' => ! $config['stock'] && ! $config['prices'],
                '../src/Feed/' => ! $config['orders'] && ! $config['stock'] && ! $config['prices'],
                '../src/Webhook/' => ! $config['orders'] && ! $config['stock'] && ! $config['prices'],
                '../src/Picking/' => ! $config['picking'],
            ])));
    }

    /**
     * Composer cannot say it: what is needed follows from the options.
     */
    private static function requireParts(bool $sells, bool $picks): void
    {
        if ($sells && ! interface_exists(OrderHandlingInterface::class)) {
            throw new InvalidConfigurationException('"hive_woocommerce.orders", "stock" and "prices" need a shop on this site. Run "composer require yiggle/hive-shop", or set all three to false to only pick the orders of WooCommerce.');
        }
        if ($picks && ! interface_exists(OrdersToPickInterface::class)) {
            throw new InvalidConfigurationException('"hive_woocommerce.picking" is true, but order picking is not installed. Run "composer require yiggle/hive-picking".');
        }
    }
}
