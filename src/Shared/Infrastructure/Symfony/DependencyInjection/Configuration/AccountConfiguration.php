<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;

/**
 * `yiggle_hive.account`: where customers see what they ordered and sent.
 *
 * @internal
 */
final class AccountConfiguration
{
    private function __construct()
    {
    }

    public static function node(): ArrayNodeDefinition
    {
        $node = new TreeBuilder('account')->getRootNode();
        \assert($node instanceof ArrayNodeDefinition);
        $node->info('The customer account: log in with a link in a mail.')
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
            ->end();

        return $node;
    }
}
