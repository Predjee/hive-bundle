<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration;

use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;

/**
 * `yiggle_hive.mail`: footer and templates of the mails.
 *
 * @internal
 */
final class MailConfiguration
{
    private function __construct()
    {
    }

    public static function node(): ArrayNodeDefinition
    {
        $node = self::root('mail')
            ->info('Footer and templates of the mails; colours, fonts and logo come from yiggle_hive.brand.')
            ->addDefaultsIfNotSet();
        $node->children()
            ->scalarNode('footer_text')
            ->info('Text at the bottom of every mail, e.g. the address of your organisation. Null shows none.')
            ->defaultNull()
            ->end()
            ->append(self::templates());

        return $node;
    }

    private static function templates(): ArrayNodeDefinition
    {
        $node = self::root('templates')
            ->info('Extra mail templates editors can choose per form, keyed by name. A string value is the HTML template.')
            ->example([
                'newsletter' => [
                    'label' => 'Newsletter',
                    'html' => 'mail/hive/newsletter.html.twig',
                    'text' => 'mail/hive/newsletter.txt.twig',
                ],
            ])
            ->useAttributeAsKey('name')
            ->normalizeKeys(false);
        self::template($node->arrayPrototype());

        return $node;
    }

    private static function template(ArrayNodeDefinition $template): void
    {
        $template
            ->beforeNormalization()
            ->ifString()
            ->then(static fn (string $html): array => [
                'html' => $html,
            ])
            ->end()
            ->children()
            ->scalarNode('label')
            ->info('Name editors see; defaults to the key.')
            ->defaultNull()
            ->end()
            ->scalarNode('html')
            ->info('Twig template of the HTML part.')
            ->isRequired()
            ->cannotBeEmpty()
            ->end()
            ->scalarNode('text')
            ->info('Twig template of the plain text part; null uses the default text template of the bundle.')
            ->defaultNull()
            ->end();
    }

    private static function root(string $name): ArrayNodeDefinition
    {
        $node = new TreeBuilder($name)->getRootNode();
        \assert($node instanceof ArrayNodeDefinition);

        return $node;
    }
}
