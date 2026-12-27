<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Who sent what, off by default as it keeps personal data.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('crm')
        ->info('Contacts: who sent which submissions and orders, on Sulu\'s own contacts.')
        ->addDefaultsIfNotSet()
        ->children()
            ->booleanNode('enabled')
                ->info('True finds or makes a contact for everybody who completes a form with an email address.')
                ->defaultFalse()
            ->end()
        ->end()
    ->end();
};
