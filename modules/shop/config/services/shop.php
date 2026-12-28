<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Scheduler\ScheduleProviderInterface;
use Yiggle\Hive\Catalog\Application\Connection\ConnectedPrice;
use Yiggle\Hive\Catalog\Application\Connection\SoldHereInterface;
use Yiggle\Hive\Catalog\Application\Feed\UnseenSalesInterface;
use Yiggle\Hive\Shared\Application\Check\SetupCheckParameters;
use Yiggle\Hive\Shared\Application\RateLimit\RateLimitPolicy;
use Yiggle\Hive\Shared\Infrastructure\Symfony\Routing\ModuleRoutes;
use Yiggle\Hive\Shop\Application\Bulk\ChangePriceOperation;
use Yiggle\Hive\Shop\Application\Bulk\SetPriceOperation;
use Yiggle\Hive\Shop\Application\Catalog\PriceFields;
use Yiggle\Hive\Shop\Application\Catalog\PriceNumber;
use Yiggle\Hive\Shop\Application\Catalog\TermsFields;
use Yiggle\Hive\Shop\Application\Checkout\CartContents;
use Yiggle\Hive\Shop\Application\Download\DownloadFilesInterface;
use Yiggle\Hive\Shop\Application\Download\NoDownloadFiles;
use Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards;
use Yiggle\Hive\Shop\Application\Price\SoldHere;
use Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock;
use Yiggle\Hive\Shop\Application\Stock\SoldButNotKnown;
use Yiggle\Hive\Shop\Infrastructure\Check\CheckoutCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\DeliveryMethodsCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\MarketRulesCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\PricesCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\SellingStoppedCheck;
use Yiggle\Hive\Shop\Infrastructure\Practice\PracticeCarrier;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Media\SuluDownloadFiles;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\BuyerGroupValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\DeliveryCountryValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\DeliveryTaxValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\ProductCollectionValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\ShippingOptionValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\TaxChoicesProvider;
use Yiggle\Hive\Shop\UserInterface\Website\AskedMailGuard;
use Yiggle\Hive\Shop\UserInterface\Website\BesideTheOrder;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\OrderButton;
use Yiggle\Hive\Shop\UserInterface\Website\ProductPrices;

/*
 * Shop context: selling catalogue items.
 */
return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
    /** @var array{enable_sulu: bool, shop: array{enabled: bool, selling: bool, max_cart_changes: int, cart_days: int, cart_offers: int, practice_carrier: bool, lowest_price_days: int, product_feed: bool, reviews: bool, review_request_days: int, gift_card_months: int, bought_together: int, cart_reminder_hours: int, stock_alerts: bool, wish_list: bool, withdrawal_countries: list<string>, price_units: array<string, string>}, spam_protection: array{interval: int}} $config */
    $config = $builder->getParameter('yiggle_hive.config');
    $builder->setParameter('yiggle_hive.shop.selling', $config['shop']['selling']);
    $builder->setParameter('yiggle_hive.shop.cart_days', $config['shop']['cart_days']);
    $builder->setParameter('yiggle_hive.shop.cart_offers', $config['shop']['cart_offers']);
    $builder->setParameter('yiggle_hive.shop.cart_reminder_hours', $config['shop']['selling'] ? $config['shop']['cart_reminder_hours'] : 0);
    $builder->setParameter('yiggle_hive.shop.practice_carrier', $config['shop']['practice_carrier']);
    $builder->setParameter('yiggle_hive.shop.product_feed', $config['shop']['selling'] && $config['shop']['product_feed']);
    $builder->setParameter('yiggle_hive.shop.reviews', $config['shop']['reviews']);
    $builder->setParameter('yiggle_hive.shop.bought_together', $config['shop']['bought_together']);
    $builder->setParameter('yiggle_hive.shop.gift_card_months', $config['shop']['gift_card_months']);
    $builder->setParameter('yiggle_hive.shop.review_request_days', $config['shop']['reviews'] ? $config['shop']['review_request_days'] : 0);
    $builder->setParameter('yiggle_hive.shop.stock_alerts', $config['shop']['selling'] && $config['shop']['stock_alerts']);
    $builder->setParameter('yiggle_hive.shop.wish_list', $config['shop']['selling'] && $config['shop']['wish_list']);
    $builder->setParameter('yiggle_hive.shop.lowest_price_days', $config['shop']['lowest_price_days']);
    $builder->setParameter('yiggle_hive.shop.withdrawal_countries', $config['shop']['withdrawal_countries']);
    $builder->setParameter('yiggle_hive.shop.price_units', $config['shop']['price_units']);
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Shop\\', '../../src/Shop/')
        ->exclude([
            __DIR__ . '/../../src/Shop/Domain/',
            __DIR__ . '/../../src/Shop/Application/Admin/*/*Input.php',
            __DIR__ . '/../../src/Shop/Application/Stock/Message/',
            __DIR__ . '/../../src/Shop/Application/GiftCard/Message/',
            __DIR__ . '/../../src/Shop/Infrastructure/Scheduler/',
            __DIR__ . '/../../src/Shop/Infrastructure/Sulu/',
            // Written through Sulu's bus.
            ...($config['enable_sulu'] ? [] : [
                __DIR__ . '/../../src/Shop/Application/Admin/Delivery/DeliveryMethodHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Agreement/PriceAgreementHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Promotion/PromotionHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Review/ReviewHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/GiftCard/GiftCardHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Order/{ChangeAddress,MoveOrder,SettleWithdrawal,ShipOrder}MessageHandler.php',
                __DIR__ . '/../../src/Shop/UserInterface/Controller/Admin/',
            ]),
        ]);
    $services->load('Yiggle\\Hive\\Shop\\Domain\\Repository\\', '../../src/Shop/Domain/Repository/');
    // What sells, as opposed to what handles an order that was placed.
    foreach ($config['shop']['selling'] ? [SellingStoppedCheck::class] : [ProductPrices::class, OrderButton::class, BesideTheOrder::class, PriceNumber::class, PriceFields::class, SetPriceOperation::class, ChangePriceOperation::class, CartContents::class, CheckoutCheck::class, PricesCheck::class, DeliveryMethodsCheck::class, MarketRulesCheck::class] as $unused) {
        $services->remove($unused);
    }
    if ($config['shop']['selling']) {
        $services->alias(SoldHereInterface::class, SoldHere::class);
        // The shop's own price filter takes the prices of connected shops in.
        $services->remove(ConnectedPrice::class);
    }
    if (! $config['shop']['practice_carrier']) {
        $services->remove(PracticeCarrier::class);
    }
    $services->alias(UnseenSalesInterface::class, SoldButNotKnown::class);
    $services->alias(DownloadFilesInterface::class, NoDownloadFiles::class);
    SetupCheckParameters::addQueuedMessages($builder, TellBackInStock::class, IssueGiftCards::class);
    foreach ([
        AskedMailGuard::PER_VISITOR => 20,
        AskedMailGuard::PER_ADDRESS => 10,
    ] as $limiter => $max) {
        $services->set($limiter, RateLimiterFactory::class)
            ->args([RateLimitPolicy::of($limiter, $max, 3600), service(RateLimitPolicy::STORAGE), service('lock.factory')]);
    }
    $services->set(CartGuard::LIMITER, RateLimiterFactory::class)
        ->args([
            RateLimitPolicy::of(CartGuard::LIMITER, $config['shop']['max_cart_changes'], $config['spam_protection']['interval']),
            service(RateLimitPolicy::STORAGE),
            service('lock.factory'),
        ]);
    ModuleRoutes::add($builder, website: [\dirname(__DIR__, 2) . '/src/Shop/UserInterface/Controller/Website/'], admin: [\dirname(__DIR__, 2) . '/src/Shop/UserInterface/Controller/Admin/']);
    if (interface_exists(ScheduleProviderInterface::class)) {
        $services->load('Yiggle\\Hive\\Shop\\Infrastructure\\Scheduler\\', '../../src/Shop/Infrastructure/Scheduler/');
    }

    if (! $config['enable_sulu']) {
        return;
    }

    $services->load('Yiggle\\Hive\\Shop\\Infrastructure\\Sulu\\', '../../src/Shop/Infrastructure/Sulu/');
    $services->alias(DownloadFilesInterface::class, SuluDownloadFiles::class);
    // Sulu reads the choices through an expression in the form metadata, so the provider is public.
    $services->alias(TermsFields::TAX_CHOICES, TaxChoicesProvider::class)->public();
    $services->set(DeliveryCountryValuesProvider::class)->public();
    $services->set(DeliveryTaxValuesProvider::class)->public();
    $services->set(ShippingOptionValuesProvider::class)->public();
    $services->set(BuyerGroupValuesProvider::class)->public();
    $services->set(ProductCollectionValuesProvider::class)->public();
};
