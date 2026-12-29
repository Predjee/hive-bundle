<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Tickets for what somebody registered for, off by default.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('tickets')
        ->info('Tickets: a code for everybody in a registration, in the mail and on a page, and a door that scans them with any phone.')
        ->addDefaultsIfNotSet()
        ->children()
            ->booleanNode('enabled')
                ->info('True adds Tickets to the admin, and a section to the settings of a form that switches them on.')
                ->defaultFalse()
            ->end()
        ->end()
    ->end();
};
