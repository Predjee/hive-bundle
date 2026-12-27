<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Getting orders off the shelves, off by default.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('picking')
        ->info('Order picking: rounds past the shelves for several orders at once, on a phone, with a scanner or on paper.')
        ->addDefaultsIfNotSet()
        ->children()
        ->booleanNode('enabled')
        ->info('True adds Sales > Order picking and a place on the shelf for each product. It needs shop.enabled.')
        ->defaultFalse()
        ->end()
        ->integerNode('orders_per_round')
        ->info('How many of the oldest orders a new round starts with; whoever picks can choose others.')
        ->defaultValue(10)
        ->min(1)
        ->max(50)
        ->end()
        ->integerNode('keep_days')
        ->info('Days after a round is done that it is kept.')
        ->defaultValue(90)
        ->min(1)
        ->end()
        ->end()
        ->end();
};
