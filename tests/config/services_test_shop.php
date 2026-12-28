<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/*
 * The admin of the shop, which a project without Sulu does not have; the test kernels run without enable_sulu.
 */
return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();
    $services->load('Yiggle\\Hive\\Shop\\Application\\Admin\\', '../../modules/shop/src/Shop/Application/Admin/{Agreement/PriceAgreementHandlers,GiftCard/GiftCardHandlers,Promotion/PromotionHandlers,Review/ReviewHandlers,Delivery/DeliveryMethodHandlers,Order/ChangeAddressMessageHandler,Order/MoveOrderMessageHandler,Order/SettleWithdrawalMessageHandler,Order/ShipOrderMessageHandler}.php');
    $services->load('Yiggle\\Hive\\Shop\\Infrastructure\\Sulu\\Inbox\\', '../../modules/shop/src/Shop/Infrastructure/Sulu/Inbox/');
    $services->load('Yiggle\\Hive\\Shop\\UserInterface\\Controller\\Admin\\', '../../modules/shop/src/Shop/UserInterface/Controller/Admin/');
};
