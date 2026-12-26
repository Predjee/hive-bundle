<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Selling what is in the catalogue, off by default.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('shop')
        ->info('The shop: prices, cart, checkout and shipping for the products of the catalogue.')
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
        ->integerNode('max_cart_changes')
        ->info('Changes to carts per IP address per spam_protection.interval; 0 disables the limit.')
        ->defaultValue(600)
        ->min(0)
        ->end()
        ->integerNode('cart_days')
        ->info('Days after its last change that a cart is kept, in the visitor\'s cookie and in the database.')
        ->defaultValue(30)
        ->min(1)
        ->max(365)
        ->end()
        ->integerNode('cart_offers')
        ->info('How many products the cart offers that go with what is in it; 0 offers none.')
        ->defaultValue(4)
        ->min(0)
        ->max(12)
        ->end()
        ->integerNode('cart_reminder_hours')
        ->info('Hours after which a customer who is logged in and agreed to mailings gets one mail about a cart they left; 0 sends none.')
        ->defaultValue(0)
        ->min(0)
        ->max(168)
        ->end()
        ->booleanNode('stock_alerts')
        ->info('Visitors can leave their address on a product that is sold out, for one mail when it is back.')
        ->defaultTrue()
        ->end()
        ->booleanNode('wish_list')
        ->info('Visitors can keep products on a wish list, which follows them once they log in to the account.')
        ->defaultTrue()
        ->end()
        ->integerNode('lowest_price_days')
        ->info('A reduced price shows the lowest price of this many days before it, 30 in the EU; 0 shows no earlier price.')
        ->defaultValue(30)
        ->min(0)
        ->max(365)
        ->end()
        ->arrayNode('withdrawal_countries')
        ->info('Countries whose customers get the link to withdraw in the mails about an order, such as [NL, DE]. Empty: every customer, while a withdrawal form is online.')
        ->scalarPrototype()
        ->validate()
        ->ifTrue(static fn (mixed $country): bool => ! is_string($country) || preg_match('/^[A-Z]{2}$/', $country) !== 1)
        ->thenInvalid('%s is no country code of two capitals.')
        ->end()
        ->end()
        ->end()
        ->arrayNode('price_units')
        ->info('The unit of the price per kilo, litre or metre, by family of measurement. A family that is not named uses its largest unit.')
        ->useAttributeAsKey('family')
        ->scalarPrototype()->end()
        ->defaultValue([
            'weight' => 'kg',
            'volume' => 'l',
            'length' => 'm',
        ])
        ->end()
        ->end()
        ->end();
};
