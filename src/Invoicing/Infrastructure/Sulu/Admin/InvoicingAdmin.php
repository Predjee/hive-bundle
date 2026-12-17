<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;

/**
 * Only registered with invoices enabled. The layout is a tab of the shop settings and needs their permission.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class InvoicingAdmin extends Admin
{
    private const int TAB_ORDER = OrderingAdminKeys::SHOP_SETTINGS_ACTIVITY_TAB_ORDER - 1;

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)
            || ! $this->securityChecker->hasPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(InvoicingAdminKeys::LAYOUT_VIEW, '/invoice-layout', InvoicingAdminKeys::LAYOUT_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.commerce.invoice_layout.editor.tab_title')
                ->setOption('tabOrder', self::TAB_ORDER)
                ->setParent(OrderingAdminKeys::SHOP_SETTINGS_VIEW)
        );
    }
}
