<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Places in a warehouse, off by default.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('warehouse')
        ->info('A warehouse: every place on the shelves with what lies there, and what came in, moved and went out.')
        ->addDefaultsIfNotSet()
        ->children()
            ->booleanNode('enabled')
                ->info('True adds Catalogue > Warehouse. It needs catalog.enabled. Order picking then sends people to where the goods are.')
                ->defaultFalse()
            ->end()
        ->end()
    ->end();
};
