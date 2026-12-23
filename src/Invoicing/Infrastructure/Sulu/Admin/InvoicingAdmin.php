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
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\NavigationPositions;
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
    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->canForm() && $this->can(InvoicingAdminKeys::SECURITY_CONTEXT)) {
            $invoices = new NavigationItem(InvoicingAdminKeys::NAVIGATION_INVOICES);
            $invoices->setPosition(NavigationPositions::INVOICES);
            $invoices->setView(InvoicingAdminKeys::LIST_VIEW);
            SalesNavigation::in($navigationItemCollection)->addChild($invoices);
        }
        if (! $this->canView()) {
            return;
        }

        $layout = new NavigationItem(InvoicingAdminKeys::NAVIGATION_INVOICE_LAYOUT);
        $layout->setPosition(NavigationPositions::INVOICE_LAYOUT);
        $layout->setView(InvoicingAdminKeys::LAYOUT_VIEW);
        $navigationItemCollection->get(HiveAdminKeys::NAVIGATION_SETTINGS)->addChild($layout);
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->canForm() && $this->can(InvoicingAdminKeys::SECURITY_CONTEXT)) {
            $viewCollection->add(
                $this->viewBuilderFactory
                    ->createListViewBuilder(InvoicingAdminKeys::LIST_VIEW, '/invoices')
                    ->setResourceKey(InvoicingAdminKeys::RESOURCE_KEY_INVOICES)
                    ->setListKey(InvoicingAdminKeys::LIST_KEY)
                    ->setTitle('yiggle_hive.commerce.invoices.title')
                    ->addListAdapters([EmptyListState::ADAPTER])
                    ->addAdapterOptions(new EmptyListState('yiggle_hive.commerce.invoices.empty', 'yiggle_hive.commerce.invoices.empty_next')->adapterOptions())
                    ->setEditView(InvoicingAdminKeys::INVOICE_VIEW)
                    ->disableColumnOptions()
            );
            $viewCollection->add(
                $this->viewBuilderFactory
                    ->createViewBuilder(InvoicingAdminKeys::INVOICE_VIEW, '/invoices/:id', InvoicingAdminKeys::INVOICE_VIEW_TYPE)
                    ->setOption('listView', InvoicingAdminKeys::LIST_VIEW)
                    ->setOption('inboxView', SubmissionAdminKeys::INBOX_VIEW)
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
        return $this->canForm() && $this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT);
    }

    private function canForm(): bool
    {
        return $this->can(FormAdminPermissions::SECURITY_CONTEXT);
    }

    private function can(string $context): bool
    {
        return $this->securityChecker->hasPermission($context, PermissionTypes::VIEW);
    }
}
