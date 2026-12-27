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
use Yiggle\Hive\Shop\Application\Admin\Order\OrderListQueryInterface;
use Yiggle\Hive\Shop\Application\Bulk\ChangePriceOperation;
use Yiggle\Hive\Shop\Application\Bulk\SetPriceOperation;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Cart\Later\CartMailerInterface;
use Yiggle\Hive\Shop\Application\Catalog\PriceFields;
use Yiggle\Hive\Shop\Application\Catalog\PriceNumber;
use Yiggle\Hive\Shop\Application\Catalog\TermsFields;
use Yiggle\Hive\Shop\Application\Checkout\CartContents;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyer;
use Yiggle\Hive\Shop\Application\Customer\KeptForBuyerInterface;
use Yiggle\Hive\Shop\Application\Customer\KnownBuyerInterface;
use Yiggle\Hive\Shop\Application\Customer\MailableBuyersInterface;
use Yiggle\Hive\Shop\Application\Customer\NoKnownBuyer;
use Yiggle\Hive\Shop\Application\Customer\NoMailableBuyers;
use Yiggle\Hive\Shop\Application\Customer\OrderAftercare;
use Yiggle\Hive\Shop\Application\Customer\OrderAftercareInterface;
use Yiggle\Hive\Shop\Application\Download\DownloadFilesInterface;
use Yiggle\Hive\Shop\Application\Download\NoDownloadFiles;
use Yiggle\Hive\Shop\Application\Fulfilment\Deliveries;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandling;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSend;
use Yiggle\Hive\Shop\Application\Fulfilment\OrdersToSendInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\PackingSlipsInterface;
use Yiggle\Hive\Shop\Application\GiftCard\GiftCardMailerInterface;
use Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards;
use Yiggle\Hive\Shop\Application\Order\BoughtTogetherInterface;
use Yiggle\Hive\Shop\Application\Order\SoldItems;
use Yiggle\Hive\Shop\Application\Order\SoldItemsInterface;
use Yiggle\Hive\Shop\Application\Price\AssistedBuyerInterface;
use Yiggle\Hive\Shop\Application\Price\BuyerGroupsInterface;
use Yiggle\Hive\Shop\Application\Price\NoBuyerGroups;
use Yiggle\Hive\Shop\Application\Price\PriceFeed;
use Yiggle\Hive\Shop\Application\Price\PriceFeedInterface;
use Yiggle\Hive\Shop\Application\Price\SoldHere;
use Yiggle\Hive\Shop\Application\Review\ReviewMailerInterface;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcels;
use Yiggle\Hive\Shop\Application\Shipping\LabelledParcelsInterface;
use Yiggle\Hive\Shop\Application\Shipping\LabelPrinterInterface;
use Yiggle\Hive\Shop\Application\Shipping\ParcelNews;
use Yiggle\Hive\Shop\Application\Shipping\ParcelNewsInterface;
use Yiggle\Hive\Shop\Application\Stock\LowStockMailerInterface;
use Yiggle\Hive\Shop\Application\Stock\Message\TellBackInStock;
use Yiggle\Hive\Shop\Application\Stock\SoldButNotKnown;
use Yiggle\Hive\Shop\Application\Stock\StockAlertMailerInterface;
use Yiggle\Hive\Shop\Application\Website\SignedPathsInterface;
use Yiggle\Hive\Shop\Application\Wish\WishLists;
use Yiggle\Hive\Shop\Application\Wish\WishListsInterface;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\GiftCardRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\OfferRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelLabelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\PriceAgreementRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\PriceRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\PromotionRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\SaleRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Shop\Domain\Repository\StockAlertRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\TermsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\WishRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\WithdrawalRepositoryInterface;
use Yiggle\Hive\Shop\Infrastructure\Check\CheckoutCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\DeliveryMethodsCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\MarketRulesCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\PricesCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\SellingStoppedCheck;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineBoughtTogether;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineCartRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineDeliveryMethodRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineFulfilmentRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineGiftCardRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineOfferRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineOrderListQuery;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineParcelLabelRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineParcelRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrinePriceAgreementRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrinePriceRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrinePromotionRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineReviewRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineSaleRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineShopForms;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineStockAlertRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineTermsRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineWishRepository;
use Yiggle\Hive\Shop\Infrastructure\Doctrine\DoctrineWithdrawalRepository;
use Yiggle\Hive\Shop\Infrastructure\Practice\PracticeCarrier;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Media\SuluDownloadFiles;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\BuyerGroupValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\DeliveryCountryValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\DeliveryTaxValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\ProductCollectionValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\ShippingOptionValuesProvider;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Metadata\TaxChoicesProvider;
use Yiggle\Hive\Shop\Infrastructure\Symfony\CartMailer;
use Yiggle\Hive\Shop\Infrastructure\Symfony\GiftCardMailer;
use Yiggle\Hive\Shop\Infrastructure\Symfony\LowStockMailer;
use Yiggle\Hive\Shop\Infrastructure\Symfony\ReviewMailer;
use Yiggle\Hive\Shop\Infrastructure\Symfony\SignedPaths;
use Yiggle\Hive\Shop\Infrastructure\Symfony\StockAlertMailer;
use Yiggle\Hive\Shop\Infrastructure\Twig\LabelPrinter;
use Yiggle\Hive\Shop\Infrastructure\Twig\PackingSlips;
use Yiggle\Hive\Shop\UserInterface\Website\AskedMailGuard;
use Yiggle\Hive\Shop\UserInterface\Website\AssistedBuyer;
use Yiggle\Hive\Shop\UserInterface\Website\BesideTheOrder;
use Yiggle\Hive\Shop\UserInterface\Website\CartGuard;
use Yiggle\Hive\Shop\UserInterface\Website\OrderButton;
use Yiggle\Hive\Shop\UserInterface\Website\ProductPrices;
use Yiggle\Hive\Shop\UserInterface\Website\RequestCart;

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
            __DIR__ . '/../../src/Shop/Application/Cart/{AddedToCart,CartLineView,CartOffer,CartView,ReducedUnits,SellableItem}.php',
            __DIR__ . '/../../src/Shop/Application/Fulfilment/{Delivery,LineToSend,OrderToSend,PackedItem}.php',
            __DIR__ . '/../../src/Shop/Application/Customer/{MailableBuyer,OrderAgain}.php',
            __DIR__ . '/../../src/Shop/Application/Cart/Later/RemindCarts.php',
            __DIR__ . '/../../src/Shop/Application/Review/{AskForReviews,ReviewableProduct,WrittenReview}.php',
            __DIR__ . '/../../src/Shop/Application/Admin/Review/{ReviewInput,ModifyReviewMessage,RemoveReviewMessage}.php',
            __DIR__ . '/../../src/Shop/Infrastructure/Symfony/{CustomerAddress,CustomerMail}.php',
            __DIR__ . '/../../src/Shop/Application/Market/SellingFacts.php',
            __DIR__ . '/../../src/Shop/Application/Website/{Offer,UnitPrice}.php',
            __DIR__ . '/../../src/Shop/Application/Admin/Delivery/{DeliveryMethodInput,CreateDeliveryMethodMessage,ModifyDeliveryMethodMessage,RemoveDeliveryMethodMessage}.php',
            __DIR__ . '/../../src/Shop/Application/Admin/Agreement/{CoveringInput,PriceAgreementInput,CreatePriceAgreementMessage,ModifyPriceAgreementMessage,RemovePriceAgreementMessage}.php',
            __DIR__ . '/../../src/Shop/Application/Admin/Order/{MoveOrderMessage,SettleWithdrawalMessage,ShipOrderMessage}.php',
            __DIR__ . '/../../src/Shop/Application/Cleanup/CleanUpShop.php',
            __DIR__ . '/../../src/Shop/Application/Stock/Message/',
            __DIR__ . '/../../src/Shop/Application/Wish/WishedProduct.php',
            __DIR__ . '/../../src/Shop/Application/GiftCard/Message/',
            __DIR__ . '/../../src/Shop/Application/Admin/GiftCard/{GiftCardInput,CreateGiftCardMessage,ModifyGiftCardMessage}.php',
            __DIR__ . '/../../src/Shop/Application/Sale/{PlannedSale,TurnSales}.php',
            __DIR__ . '/../../src/Shop/Application/Admin/Promotion/{PromotionInput,CreatePromotionMessage,ModifyPromotionMessage,RemovePromotionMessage}.php',
            __DIR__ . '/../../src/Shop/UserInterface/Website/{PriceLook,PriceQuestion}.php',
            __DIR__ . '/../../src/Shop/Application/Shipping/{ParcelContents,PickupPoint,PickupPointSearch,PrintedLabels,Shipment,ShippedGoods,ShippingAddress,ShippingContact,ShippingFailed,ShippingOption}.php',
            __DIR__ . '/../../src/Shop/Application/Delivery/DeliveryChoice.php',
            __DIR__ . '/../../src/Shop/Infrastructure/Scheduler/',
            __DIR__ . '/../../src/Shop/Infrastructure/Sulu/',
            // Written through Sulu's bus.
            ...($config['enable_sulu'] ? [] : [
                __DIR__ . '/../../src/Shop/Application/Admin/Delivery/DeliveryMethodHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Agreement/PriceAgreementHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Promotion/PromotionHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Review/ReviewHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/GiftCard/GiftCardHandlers.php',
                __DIR__ . '/../../src/Shop/Application/Admin/Order/{MoveOrder,SettleWithdrawal,ShipOrder}MessageHandler.php',
                __DIR__ . '/../../src/Shop/UserInterface/Controller/Admin/',
            ]),
        ]);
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
    $services->alias(SoldItemsInterface::class, SoldItems::class);
    $services->alias(CartRepositoryInterface::class, DoctrineCartRepository::class);
    $services->alias(ShopFormsInterface::class, DoctrineShopForms::class);
    $services->alias(CurrentCartInterface::class, RequestCart::class);
    $services->alias(DeliveryMethodRepositoryInterface::class, DoctrineDeliveryMethodRepository::class);
    $services->alias(DeliveriesInterface::class, Deliveries::class);
    $services->alias(OrderAftercareInterface::class, OrderAftercare::class);
    $services->alias(OrderHandlingInterface::class, OrderHandling::class);
    $services->alias(OrdersToSendInterface::class, OrdersToSend::class);
    $services->alias(PackingSlipsInterface::class, PackingSlips::class);
    $services->alias(ParcelRepositoryInterface::class, DoctrineParcelRepository::class);
    $services->alias(ParcelLabelRepositoryInterface::class, DoctrineParcelLabelRepository::class);
    $services->alias(LabelledParcelsInterface::class, LabelledParcels::class);
    $services->alias(ParcelNewsInterface::class, ParcelNews::class);
    $services->alias(LabelPrinterInterface::class, LabelPrinter::class);
    $services->alias(FulfilmentRepositoryInterface::class, DoctrineFulfilmentRepository::class);
    $services->alias(OrderListQueryInterface::class, DoctrineOrderListQuery::class);
    $services->alias(LowStockMailerInterface::class, LowStockMailer::class);
    $services->alias(OfferRepositoryInterface::class, DoctrineOfferRepository::class);
    $services->alias(PriceFeedInterface::class, PriceFeed::class);
    $services->alias(UnseenSalesInterface::class, SoldButNotKnown::class);
    $services->alias(PromotionRepositoryInterface::class, DoctrinePromotionRepository::class);
    $services->alias(AssistedBuyerInterface::class, AssistedBuyer::class);
    $services->alias(PriceAgreementRepositoryInterface::class, DoctrinePriceAgreementRepository::class);
    $services->alias(BuyerGroupsInterface::class, NoBuyerGroups::class);
    $services->alias(KnownBuyerInterface::class, NoKnownBuyer::class);
    $services->alias(MailableBuyersInterface::class, NoMailableBuyers::class);
    $services->alias(CartMailerInterface::class, CartMailer::class);
    $services->alias(SignedPathsInterface::class, SignedPaths::class);
    $services->alias(DownloadFilesInterface::class, NoDownloadFiles::class);
    $services->alias(BoughtTogetherInterface::class, DoctrineBoughtTogether::class);
    $services->alias(GiftCardMailerInterface::class, GiftCardMailer::class);
    $services->alias(GiftCardRepositoryInterface::class, DoctrineGiftCardRepository::class);
    $services->alias(ReviewMailerInterface::class, ReviewMailer::class);
    $services->alias(ReviewRepositoryInterface::class, DoctrineReviewRepository::class);
    $services->alias(KeptForBuyerInterface::class, KeptForBuyer::class);
    $services->alias(WishListsInterface::class, WishLists::class);
    $services->alias(WishRepositoryInterface::class, DoctrineWishRepository::class);
    $services->alias(StockAlertRepositoryInterface::class, DoctrineStockAlertRepository::class);
    $services->alias(StockAlertMailerInterface::class, StockAlertMailer::class);
    SetupCheckParameters::addQueuedMessages($builder, TellBackInStock::class, IssueGiftCards::class);
    foreach ([
        AskedMailGuard::PER_VISITOR => 20,
        AskedMailGuard::PER_ADDRESS => 10,
    ] as $limiter => $max) {
        $services->set($limiter, RateLimiterFactory::class)
            ->args([RateLimitPolicy::of($limiter, $max, 3600), service(RateLimitPolicy::STORAGE), service('lock.factory')]);
    }
    $services->alias(PriceRepositoryInterface::class, DoctrinePriceRepository::class);
    $services->alias(SaleRepositoryInterface::class, DoctrineSaleRepository::class);
    $services->alias(TermsRepositoryInterface::class, DoctrineTermsRepository::class);
    $services->alias(WithdrawalRepositoryInterface::class, DoctrineWithdrawalRepository::class);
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
