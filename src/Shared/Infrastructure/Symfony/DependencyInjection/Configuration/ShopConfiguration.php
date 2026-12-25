<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;

/**
 * `yiggle_hive.shop`: selling what is in the catalogue, off by default.
 *
 * @internal
 */
final class ShopConfiguration
{
    private function __construct()
    {
    }

    public static function node(): ArrayNodeDefinition
    {
        $node = new TreeBuilder('shop')->getRootNode();
        \assert($node instanceof ArrayNodeDefinition);
        $node->info('The shop: prices, cart, checkout and shipping for the products of the catalogue.')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->info('True adds the shop and its admin. It needs catalog.enabled and commerce.enabled.')
            ->defaultFalse()
            ->end()
            ->booleanNode('selling')
            ->info('False takes no new orders and shows no prices, while the orders there are can be handled: for moving to another shop.')
            ->defaultTrue()
            ->end()
            ->append(self::currency())
            ->integerNode('cart_days')
            ->info('Days after its last change that a cart is kept, in the visitor\'s cookie and in the database.')
            ->defaultValue(30)
            ->min(1)
            ->max(365)
            ->end();

        return $node;
    }

    private static function currency(): NodeDefinition
    {
        $node = new TreeBuilder('currency', 'scalar')->getRootNode();
        $node->info('The currency of every price, as an ISO 4217 code. Prices entered in another currency are kept but not used.');
        $node->defaultValue('EUR')
            ->validate()
            ->ifTrue(static fn (mixed $code): bool => ! \is_string($code) || preg_match('/^[A-Z]{3}$/D', $code) !== 1)
            ->thenInvalid('%s is not a currency code of three capitals, such as EUR.')
            ->end();
        $node->example('EUR');

        return $node;
    }

    /**
     * The shop sells the products of the catalogue through orders, so it needs both.
     *
     * @param array<string, mixed> $config all of `yiggle_hive`
     *
     * @return array<string, mixed>
     */
    public static function checked(array $config): array
    {
        $isOn = static fn (string $slice): bool => \is_array($config[$slice] ?? null) && ($config[$slice]['enabled'] ?? false) === true;
        $missing = array_filter(['catalog', 'commerce'], static fn (string $slice): bool => ! $isOn($slice));
        if ($isOn('shop') && $missing !== []) {
            throw new \InvalidArgumentException(\sprintf('"shop.enabled" is true, but the shop sells the products of the catalogue through orders. Set "%s.enabled" to true as well.', implode('.enabled" and "', $missing)));
        }

        return $config;
    }
}
