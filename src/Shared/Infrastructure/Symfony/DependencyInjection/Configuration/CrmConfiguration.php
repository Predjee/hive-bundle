<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;

/**
 * `yiggle_hive.crm`: who sent what, off by default as it keeps personal data.
 *
 * @internal
 */
final class CrmConfiguration
{
    private function __construct()
    {
    }

    public static function node(): ArrayNodeDefinition
    {
        $node = new TreeBuilder('crm')->getRootNode();
        \assert($node instanceof ArrayNodeDefinition);
        $node->info('Contacts: who sent which submissions and orders, on Sulu\'s own contacts.')
            ->addDefaultsIfNotSet()
            ->children()
            ->booleanNode('enabled')
            ->info('True finds or makes a contact for everybody who completes a form with an email address.')
            ->defaultFalse()
            ->end();

        return $node;
    }
}
