<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Admin;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Only registered with commerce enabled.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class OrderingAdmin extends Admin
{
    private const int POSITION = 10;

    /**
     * Under *Sales*, after the orders and invoices it adds up.
     */
    private const int POSITION_REPORT = 20;

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly ?ActivityViewBuilderFactoryInterface $activityViewBuilderFactory = null,
    ) {
    }

    // Keeps its permissions in their place in the role editor.
    #[\Override]
    public static function getPriority(): int
    {
        return 10;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->canReport()) {
            $report = new NavigationItem(OrderingAdminKeys::NAVIGATION_SALES_REPORT);
            $report->setPosition(self::POSITION_REPORT);
            $report->setView(OrderingAdminKeys::SALES_REPORT_VIEW);
            SalesNavigation::in($navigationItemCollection)->addChild($report);
        }
        if (! $this->canForm(PermissionTypes::VIEW) || ! $this->canShopSettings(PermissionTypes::VIEW)) {
            return;
        }

        $shop = new NavigationItem(OrderingAdminKeys::NAVIGATION_SHOP_SETTINGS);
        $shop->setPosition(self::POSITION);
        $shop->setView(OrderingAdminKeys::SHOP_SETTINGS_VIEW);
        $navigationItemCollection->get(HiveAdminKeys::NAVIGATION_SETTINGS)->addChild($shop);
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->canReport()) {
            $viewCollection->add($this->viewBuilderFactory->createViewBuilder(OrderingAdminKeys::SALES_REPORT_VIEW, '/sales-report', OrderingAdminKeys::SALES_REPORT_VIEW));
        }
        if ($this->canForm(PermissionTypes::VIEW) && $this->canShopSettings(PermissionTypes::VIEW)) {
            $this->configureShopSettings($viewCollection, $this->canShopSettings(PermissionTypes::EDIT));
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
                    OrderingAdminKeys::SALES_REPORT_SECURITY_CONTEXT => [PermissionTypes::VIEW],
                ],
            ],
        ];
    }

    /**
     * One record without a list: the id is a route default, so the navigation item opens it directly.
     */
    private function configureShopSettings(ViewCollection $viewCollection, bool $canEdit): void
    {
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(OrderingAdminKeys::SHOP_SETTINGS_VIEW, '/shop-settings')
                ->setResourceKey(OrderingAdminKeys::RESOURCE_KEY_SHOP_SETTINGS)
                ->setTitleProperty('')
                ->setAttributeDefault('id', OrderingActivity::SHOP_SETTINGS_ID)
        );
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.details', '/details', HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.commerce.shop_settings.title')
                ->setOption('resourceKey', OrderingAdminKeys::RESOURCE_KEY_SHOP_SETTINGS)
                ->setOption('formKey', OrderingAdminKeys::FORM_SHOP_SETTINGS)
                ->setOption('toolbarActions', $canEdit ? [new ToolbarAction('sulu_admin.save')] : [])
                ->setParent(OrderingAdminKeys::SHOP_SETTINGS_VIEW)
        );

        if ($this->activityViewBuilderFactory?->hasActivityListPermission() === true) {
            $viewCollection->add(
                $this->activityViewBuilderFactory
                    ->createActivityListViewBuilder(OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.activity', '/activities', OrderingAdminKeys::RESOURCE_KEY_SHOP_SETTINGS)
                    ->setTabOrder(OrderingAdminKeys::SHOP_SETTINGS_ACTIVITY_TAB_ORDER)
                    ->setParent(OrderingAdminKeys::SHOP_SETTINGS_VIEW)
            );
        }
    }

    private function canReport(): bool
    {
        return $this->securityChecker->hasPermission(OrderingAdminKeys::SALES_REPORT_SECURITY_CONTEXT, PermissionTypes::VIEW)
            && $this->securityChecker->hasPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
    }

    private function canForm(string $permission): bool
    {
        return $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, $permission);
    }

    private function canShopSettings(string $permission): bool
    {
        return $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)
            && $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, $permission);
    }
}
