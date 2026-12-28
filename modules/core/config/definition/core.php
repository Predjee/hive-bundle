<?php

declare(strict_types=1);

use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration\BrandConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration\MailConfiguration;
use Yiggle\Hive\Shared\Infrastructure\Symfony\DependencyInjection\Configuration\PageAddress;

/*
 * What every slice uses: the house style, mail, styling and the queue.
 */
return static function (NodeBuilder $options): void {
    $options->booleanNode('enable_sulu')
        ->info('Register the Sulu admin integration (admin controllers, navigation, media and trash support). Null turns it on when SuluAdminBundle is registered.')
        ->defaultNull()
    ->end()
    ->scalarNode('currency')
        ->info('What the site sells in, as an ISO 4217 code: the prices of products, amounts in discount codes and new forms. Product prices entered in another currency are kept but not used.')
        ->example('EUR')
        ->defaultValue('EUR')
        ->validate()
            ->ifTrue(static fn (mixed $code): bool => ! \is_string($code) || preg_match('/^[A-Z]{3}$/D', $code) !== 1)
            ->thenInvalid('%s is not a currency code of three capitals, such as EUR.')
        ->end()
    ->end()
    ->arrayNode('pages')
        ->info('Addresses of your own for the pages under /_hive/<language>, by what comes after the language there. Sulu\'s part for the language comes before them; the addresses under /_hive keep working.')
        ->example([
            'cart' => [
                'en' => '/cart',
                'nl' => '/winkelwagen',
            ],
            'checkout' => '/checkout',
        ])
        ->normalizeKeys(false)
        ->useAttributeAsKey('page')
        ->arrayPrototype()
            ->beforeNormalization()->castToArray()->end()
            ->beforeNormalization()->ifArray()->then(PageAddress::perLanguage(...))->end()
            ->normalizeKeys(false)
            ->useAttributeAsKey('language')
            ->scalarPrototype()
                ->validate()->ifTrue(PageAddress::isWrong(...))->thenInvalid(PageAddress::MESSAGE)->end()
            ->end()
        ->end()
    ->end()
    ->arrayNode('webspace_pages')
        ->info('The same for one webspace, by its key. What is not here comes from "pages".')
        ->normalizeKeys(false)
        ->useAttributeAsKey('webspace')
        ->arrayPrototype()
            ->normalizeKeys(false)
            ->useAttributeAsKey('page')
            ->arrayPrototype()
                ->beforeNormalization()->castToArray()->end()
                ->beforeNormalization()->ifArray()->then(PageAddress::perLanguage(...))->end()
                ->normalizeKeys(false)
                ->useAttributeAsKey('language')
                ->scalarPrototype()
                    ->validate()->ifTrue(PageAddress::isWrong(...))->thenInvalid(PageAddress::MESSAGE)->end()
                ->end()
            ->end()
        ->end()
    ->end()
    ->arrayNode('theme')
        ->info('Framework-agnostic styling of the form and catalogue templates; see docs/developer/extending/templates.md.')
        ->addDefaultsIfNotSet()
        ->children()
            ->arrayNode('classes')
                ->info('Extra CSS classes per element (hive_class keys, plus width_1 … width_12), e.g. button_primary: "btn btn-primary".')
                ->example([
                    'button_primary' => 'btn btn-primary',
                    'input' => 'form-control',
                ])
                ->useAttributeAsKey('element')
                ->scalarPrototype()->end()
            ->end()
            ->integerNode('heading_level')
                ->info('Heading level of the step title (1-5); lower levels follow it.')
                ->defaultValue(2)
                ->min(1)
                ->max(5)
            ->end()
            ->scalarNode('page_template')
                ->info('The layout of your site, for the pages of the bundle such as the cart, a product and *Pay again*; it needs a block "body" or "content". Null renders a minimal page.')
                ->example('base.html.twig')
                ->defaultNull()
            ->end()
        ->end()
    ->end()
    ->arrayNode('processing')
        ->info('Messenger transports shown on the processing dashboard.')
        ->addDefaultsIfNotSet()
        ->children()
            ->scalarNode('queue_transport')
                ->info('Transport the bundle messages are routed to (framework.messenger.routing).')
                ->defaultValue('async')
                ->cannotBeEmpty()
            ->end()
            ->scalarNode('failure_transport')
                ->info('Transport failed messages end up in (framework.messenger.failure_transport).')
                ->defaultValue('failed')
                ->cannotBeEmpty()
            ->end()
        ->end()
    ->end()
    ->append(BrandConfiguration::node())
    ->append(MailConfiguration::node());
};
