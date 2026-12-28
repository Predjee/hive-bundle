<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Only registered with invoices enabled. *Invoices* opens *Sales*, as daily work comes first, and needs its own
 * permission; the layout is a shop setting and needs theirs, so it comes after the shop settings.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class InvoicingAdmin extends Admin
{
    private const int POSITION_INVOICES = 10;

    private const int POSITION_LAYOUT = 30;

    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->canSeeInvoices()) {
            $invoices = new NavigationItem(InvoicingAdminKeys::NAVIGATION_INVOICES);
            $invoices->setPosition(self::POSITION_INVOICES);
            $invoices->setView(InvoicingAdminKeys::LIST_VIEW);
            SalesNavigation::in($navigationItemCollection)->addChild($invoices);
        }
        if (! $this->canView()) {
            return;
        }

        $layout = new NavigationItem(InvoicingAdminKeys::NAVIGATION_INVOICE_LAYOUT);
        $layout->setPosition(self::POSITION_LAYOUT);
        $layout->setView(InvoicingAdminKeys::LAYOUT_VIEW);
        $navigationItemCollection->get(HiveAdminKeys::NAVIGATION_SETTINGS)->addChild($layout);
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->canSeeInvoices()) {
            $viewCollection->add(
                $this->viewBuilderFactory
                    ->createViewBuilder(InvoicingAdminKeys::LIST_VIEW, '/invoices', InvoicingAdminKeys::LIST_VIEW_TYPE)
                    // Without the forms there is no inbox to open one in.
                    ->setOption('inboxView', $this->can(FormAdminPermissions::SECURITY_CONTEXT) ? SubmissionAdminKeys::INBOX_VIEW : null)
            );
        }
        if (! $this->canView()) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(InvoicingAdminKeys::LAYOUT_VIEW, '/invoice-layout', InvoicingAdminKeys::LAYOUT_VIEW_TYPE)
        );
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    InvoicingAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW],
                ],
            ],
        ];
    }

    private function canView(): bool
    {
        return $this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT);
    }

    private function canSeeInvoices(): bool
    {
        return $this->can(InvoicingAdminKeys::SECURITY_CONTEXT) && $this->can(SubmissionAdminKeys::SECURITY_CONTEXT);
    }

    private function can(string $context): bool
    {
        return $this->securityChecker->hasPermission($context, PermissionTypes::VIEW);
    }
}
