<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Kernel;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Yiggle\Hive\Form\Application\Admin\Settings\FormSettingsSectionInterface;
use Yiggle\Hive\Form\Application\Admin\Structure\FormKindStarter;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Download\DownloadFilesInterface;
use Yiggle\Hive\Shop\Application\Download\DownloadLink;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveryWebhookSection;
use Yiggle\Hive\Shop\Application\GiftCard\MessageHandler\IssueGiftCardsHandler;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Infrastructure\Check\MarketRulesCheck;
use Yiggle\Hive\Shop\Infrastructure\Check\PricesCheck;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox\FulfilmentDetailContributor;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox\FulfilmentNotice;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox\GoodsToPack;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox\LabelNotice;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox\ParcelNotices;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox\WithdrawalDetailContributor;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Settings\FulfilmentMailsSection;
use Yiggle\Hive\Submission\Application\Summary\AnswerSummaryBuilder;
use Yiggle\Hive\Tests\Support\Shop\TestDownloadFiles;

/**
 * The shop switched on, with search.
 */
class ShopTestKernel extends CatalogSearchTestKernel
{
    #[\Override]
    public function getCacheDir(): string
    {
        return parent::getCacheDir() . '_shop';
    }

    #[\Override]
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        parent::configureRoutes($routes);
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-shop/src/Shop/UserInterface/Controller/Website/', 'attribute');
        $routes->import(\dirname(__DIR__, 2) . '/packages/hive-shop/src/Shop/UserInterface/Controller/Admin/', 'attribute');
    }

    #[\Override]
    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        parent::configureContainer($container, $loader);
        $loader->load(\dirname(__DIR__) . '/config/services_test_shop.php');
        $container->setAlias('test.shop_availability', ShopAvailability::class)->setPublic(true);
        if ($this->sells()) {
            $container->setAlias('test.shop_prices_check', PricesCheck::class)->setPublic(true);
            $container->setAlias('test.market_rules_check', MarketRulesCheck::class)->setPublic(true);
        }
        $container->setAlias('test.checkout_form_kind', CheckoutFormKind::class)->setPublic(true);
        $container->setAlias(DownloadFilesInterface::class, TestDownloadFiles::class);
        $container->register(TestDownloadFiles::class);
        $container->setAlias('test.order_refunds', OrderRefunds::class)->setPublic(true);
        $container->setAlias('test.issue_gift_cards', IssueGiftCardsHandler::class)->setPublic(true);
        $container->setAlias('test.download_link', DownloadLink::class)->setPublic(true);
        $container->setAlias('test.answer_summary_builder', AnswerSummaryBuilder::class)->setPublic(true);
        $container->setAlias('test.form_kind_starter', FormKindStarter::class)->setPublic(true);

        $container->setAlias('test.delivery_webhook_section', DeliveryWebhookSection::class)->setPublic(true);
        $container->setAlias('test.withdrawal_form_kind', WithdrawalFormKind::class)->setPublic(true);

        // Sulu's admin classes stay out of the test kernels; these need none of Sulu.
        $container->register(FulfilmentMailsSection::class)->setAutowired(true)->addTag(FormSettingsSectionInterface::class);
        $container->register(FulfilmentNotice::class)->setAutowired(true);
        $container->register(ParcelNotices::class)->setAutowired(true);
        $container->register(GoodsToPack::class)->setAutowired(true);
        $container->register(LabelNotice::class)->setAutowired(true);
        $container->register(FulfilmentDetailContributor::class)->setAutowired(true)->setAutoconfigured(true);
        $container->register(WithdrawalDetailContributor::class)->setAutowired(true)->setAutoconfigured(true);

        $container->loadFromExtension($this->configurationKey(), [
            'commerce' => [
                'enabled' => true,
            ],
            'shop' => [
                'enabled' => true,
            ],
        ]);
    }

    protected function sells(): bool
    {
        return true;
    }
}
