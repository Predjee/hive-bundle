<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;

/*
 * Where customers see what they ordered and sent.
 */
return static function (NodeBuilder $options): void {
    $options->arrayNode('account')
        ->info('The customer account: log in with a link in a mail.')
        ->addDefaultsIfNotSet()
        ->children()
            ->booleanNode('enabled')
                ->info('True adds the account pages. It needs crm.enabled, as an account shows what belongs to a contact.')
                ->defaultFalse()
            ->end()
            ->integerNode('days')
                ->info('How long a browser stays logged in.')
                ->defaultValue(30)
                ->min(1)
                ->max(365)
            ->end()
        ->end()
    ->end();
};
