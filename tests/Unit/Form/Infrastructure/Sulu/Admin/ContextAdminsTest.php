<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\View;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountAdmin;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountViews;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormAdmin;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Infrastructure\Sulu\Admin\InvoicingAdmin;
use Yiggle\Hive\Notification\Application\Webhook\Admin\WebhookAdminKeys;
use Yiggle\Hive\Notification\Infrastructure\Mail\Sulu\Admin\UnconfirmedAdmin;
use Yiggle\Hive\Notification\Infrastructure\Webhook\Sulu\Admin\WebhookAdmin;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Ordering\Infrastructure\Sulu\Admin\OrderingAdmin;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\PaymentAdmin;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Processing\Infrastructure\Sulu\Admin\ProcessingAdmin;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\HiveSettingsAdmin;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Brand\BrandAdmin;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Infrastructure\Sulu\Admin\SubmissionAdmin;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

/**
 * Run in Sulu's order (descending priority).
 */
final class ContextAdminsTest extends TestCase
{
    public function testFormsOpenTheListSalesHoldsTheMoneyScreensHiveSettingsTheConfigurationAndSettingsProcessing(): void
    {
        $menu = $this->navigation(new TestSecurityChecker());

        self::assertSame(FormAdminKeys::LIST_VIEW, $menu->get(FormAdminKeys::NAVIGATION_FORMS)->getView());
        self::assertSame([], $menu->get(FormAdminKeys::NAVIGATION_FORMS)->getChildren());
        self::assertNull($menu->get(HiveAdminKeys::NAVIGATION_SALES)->getView());
        self::assertSame(
            [InvoicingAdminKeys::LIST_VIEW, DiscountAdminKeys::DISCOUNT_LIST_VIEW, OrderingAdminKeys::SALES_REPORT_VIEW],
            $this->childViews($menu, HiveAdminKeys::NAVIGATION_SALES),
        );
        self::assertSame(
            [OrderingAdminKeys::SHOP_SETTINGS_VIEW, BrandAdminKeys::VIEW, InvoicingAdminKeys::LAYOUT_VIEW],
            $this->childViews($menu, HiveAdminKeys::NAVIGATION_SETTINGS),
        );
        self::assertSame([ProcessingAdminKeys::VIEW], $this->childViews($menu, Admin::SETTINGS_NAVIGATION_ITEM), 'Processing is for technical roles, with Sulu\'s own tools.');
    }

    public function testFormTabsOfOtherContextsKeepFormsActive(): void
    {
        $childViews = $this->navigation(new TestSecurityChecker())->get(FormAdminKeys::NAVIGATION_FORMS)->getChildViews();
        foreach ([
            FormAdminKeys::EDIT_VIEW . '.steps',
            FormAdminKeys::EDIT_VIEW . '.submissions',
            FormAdminKeys::EDIT_VIEW . '.results',
            PaymentAdminKeys::PAYMENT_VIEW,
        ] as $view) {
            self::assertContains($view, $childViews);
        }
        self::assertNotContains(DiscountAdminKeys::DISCOUNT_EDIT_VIEW . '.details', $childViews);
    }

    public function testDiscountCodesAreAMenuItemThatStaysActiveOnCodesAndSeries(): void
    {
        $codes = $this->navigation(new TestSecurityChecker())->get(HiveAdminKeys::NAVIGATION_SALES)->getChildren()[0];
        self::assertSame(DiscountAdminKeys::NAVIGATION_DISCOUNT_CODES, $codes->getName());
        self::assertSame(DiscountAdminKeys::DISCOUNT_LIST_VIEW, $codes->getView());
        foreach ([DiscountAdminKeys::DISCOUNT_EDIT_VIEW . '.details', DiscountAdminKeys::SERIES_EDIT_VIEW . '.codes'] as $view) {
            self::assertContains($view, $codes->getChildViews());
        }

        $views = $this->views();
        self::assertNull($views[DiscountAdminKeys::DISCOUNT_LIST_VIEW]->getParent());
        self::assertNull($views[FormAdminKeys::LIST_VIEW]->getParent());
    }

    public function testWithoutThePaymentPermissionSalesHasNoDiscountCodes(): void
    {
        self::assertSame(
            [InvoicingAdminKeys::LIST_VIEW, OrderingAdminKeys::SALES_REPORT_VIEW],
            $this->childViews($this->navigation($this->denying(PaymentAdminKeys::SECURITY_CONTEXT)), HiveAdminKeys::NAVIGATION_SALES),
        );
        $withoutForms = $this->denying(FormAdminPermissions::SECURITY_CONTEXT);
        self::assertSame(
            [InvoicingAdminKeys::LIST_VIEW, OrderingAdminKeys::SALES_REPORT_VIEW],
            $this->childViews($this->navigation($withoutForms), HiveAdminKeys::NAVIGATION_SALES),
            'A bookkeeper needs no forms.',
        );
        self::assertNull($this->views($withoutForms)[InvoicingAdminKeys::LIST_VIEW]->getOption('inboxView'), 'And gets no button to an inbox that is not there.');
        self::assertContains(OrderingAdminKeys::SHOP_SETTINGS_VIEW, $this->childViews($this->navigation($withoutForms), HiveAdminKeys::NAVIGATION_SETTINGS));
    }

    public function testProcessingIsHiddenWithoutItsPermission(): void
    {
        self::assertNotContains(ProcessingAdminKeys::VIEW, $this->childViews($this->navigation($this->denying(ProcessingAdminKeys::SECURITY_CONTEXT)), Admin::SETTINGS_NAVIGATION_ITEM));
    }

    public function testShopSettingsAreHiddenWithoutTheirPermission(): void
    {
        self::assertNotContains(
            OrderingAdminKeys::SHOP_SETTINGS_VIEW,
            $this->childViews($this->navigation($this->denying(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT)), HiveAdminKeys::NAVIGATION_SETTINGS),
        );
    }

    public function testShopSettingsAreASettingsDocumentThatOnlySavesWithEdit(): void
    {
        $details = OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.details';

        self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $this->views()[$details]->getType());
        self::assertSame(['sulu_admin.save'], $this->toolbarActions($this->views()[$details]));
        self::assertSame([], $this->toolbarActions($this->views($this->denying(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT))[$details]));
    }

    public function testTheInvoiceLayoutOpensOnItsOwnAndNeedsTheShopSettingsPermission(): void
    {
        $views = $this->views();

        self::assertSame(InvoicingAdminKeys::LAYOUT_VIEW_TYPE, $views[InvoicingAdminKeys::LAYOUT_VIEW]->getType());
        self::assertNull($views[InvoicingAdminKeys::LAYOUT_VIEW]->getParent());
        self::assertSame([OrderingAdminKeys::SHOP_SETTINGS_VIEW . '.details'], $this->tabsInSuluOrder($views, OrderingAdminKeys::SHOP_SETTINGS_VIEW));
        self::assertArrayNotHasKey(InvoicingAdminKeys::LAYOUT_VIEW, $this->views($this->denying(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT)));
    }

    public function testTheInvoiceListNeedsItsOwnPermission(): void
    {
        $denied = $this->denying(InvoicingAdminKeys::SECURITY_CONTEXT);

        self::assertNotContains(InvoicingAdminKeys::LIST_VIEW, $this->childViews($this->navigation($denied), HiveAdminKeys::NAVIGATION_SALES));
        self::assertArrayNotHasKey(InvoicingAdminKeys::LIST_VIEW, $this->views($denied));
        self::assertSame(InvoicingAdminKeys::LIST_VIEW_TYPE, $this->views()[InvoicingAdminKeys::LIST_VIEW]->getType());
        self::assertSame(SubmissionAdminKeys::INBOX_VIEW, $this->views()[InvoicingAdminKeys::LIST_VIEW]->getOption('inboxView'));
    }

    public function testDiscountDetailsAreSettingsDocumentsAndAddViewsOpenTheEditView(): void
    {
        $views = $this->views();

        foreach ([
            DiscountAdminKeys::DISCOUNT_ADD_VIEW => DiscountAdminKeys::DISCOUNT_EDIT_VIEW,
            DiscountAdminKeys::SERIES_ADD_VIEW => DiscountAdminKeys::SERIES_EDIT_VIEW,
        ] as $add => $edit) {
            self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $views[$add . '.details']->getType());
            self::assertSame($edit, $views[$add . '.details']->getOption('editView'));
            self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $views[$edit . '.details']->getType());
        }
        self::assertSame(
            ['sulu_admin.save', DiscountAdminKeys::DOWNLOAD_CODES_ACTION, 'sulu_admin.delete'],
            $this->toolbarActions($views[DiscountAdminKeys::SERIES_EDIT_VIEW . '.details']),
        );
        self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $views[DiscountAdminKeys::SERIES_CODE_EDIT_VIEW . '.details']->getType());
    }

    public function testShopSettingsDoNotNeedThePaymentPermission(): void
    {
        self::assertContains(
            OrderingAdminKeys::SHOP_SETTINGS_VIEW,
            $this->childViews($this->navigation($this->denying(PaymentAdminKeys::SECURITY_CONTEXT)), HiveAdminKeys::NAVIGATION_SETTINGS),
        );
    }

    public function testProcessingStaysWithoutTheFormPermission(): void
    {
        $menu = $this->navigation($this->denying(FormAdminPermissions::SECURITY_CONTEXT));

        self::assertFalse($menu->has(FormAdminKeys::NAVIGATION_FORMS));
        self::assertContains(ProcessingAdminKeys::VIEW, $this->childViews($menu, Admin::SETTINGS_NAVIGATION_ITEM));
    }

    public function testAnExistingFormOpensOnTheOverviewAndTabsFollowTheWork(): void
    {
        $views = $this->views();

        self::assertSame([
            FormAdminKeys::OVERVIEW_VIEW,
            FormAdminKeys::EDIT_VIEW . '.steps',
            FormAdminKeys::EDIT_VIEW . '.details',
            FormAdminKeys::EDIT_VIEW . '.email',
            PaymentAdminKeys::PAYMENT_VIEW,
            FormAdminKeys::EDIT_VIEW . '.submissions',
            FormAdminKeys::EDIT_VIEW . '.results',
            FormAdminKeys::EDIT_VIEW . '.permissions',
        ], $this->tabsInSuluOrder($views, FormAdminKeys::EDIT_VIEW));
        self::assertSame('yiggle_hive.form.tabs.settings', $views[FormAdminKeys::EDIT_VIEW . '.details']->getOption('tabTitle'));
        self::assertSame('hive_form_settings', $views[FormAdminKeys::EDIT_VIEW . '.details']->getOption('formKey'));
        self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $views[FormAdminKeys::EDIT_VIEW . '.details']->getType());
        self::assertSame('/details', $views[FormAdminKeys::EDIT_VIEW . '.details']->getPath());
        self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $views[FormAdminKeys::EDIT_VIEW . '.email']->getType());
        // What can be chosen in a setting, such as a ticket for each participant, comes from the questions of the form.
        foreach ([FormAdminKeys::EDIT_VIEW . '.details', FormAdminKeys::EDIT_VIEW . '.email', PaymentAdminKeys::PAYMENT_VIEW] as $tab) {
            self::assertSame(['id'], $views[$tab]->getOption('routerAttributesToFormMetadata'), $tab);
        }
    }

    public function testThePermissionsTabNeedsTheSecurityPermissionOnForms(): void
    {
        $views = $this->views($this->denying(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::SECURITY));

        self::assertArrayNotHasKey(FormAdminKeys::EDIT_VIEW . '.permissions', $views);
    }

    public function testThePaymentTabEditsTheFormResourceThroughItsOwnMetadata(): void
    {
        $payment = $this->views()[PaymentAdminKeys::PAYMENT_VIEW];

        self::assertSame(FormAdminKeys::RESOURCE_KEY, $payment->getOption('resourceKey'));
        self::assertSame('hive_form_payment', $payment->getOption('formKey'));
        self::assertSame('yiggle_hive.commerce.tabs.payment', $payment->getOption('tabTitle'));
        self::assertSame(HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE, $payment->getType());
    }

    public function testPaymentIsHiddenWithoutItsViewPermission(): void
    {
        $views = $this->views($this->denying(PaymentAdminKeys::SECURITY_CONTEXT));
        self::assertArrayNotHasKey(PaymentAdminKeys::PAYMENT_VIEW, $views);
        self::assertArrayNotHasKey(DiscountAdminKeys::DISCOUNT_LIST_VIEW, $views);
    }

    public function testWithoutPaymentEditTheCodesAreReadOnly(): void
    {
        $views = $this->views($this->denying(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT));
        self::assertArrayNotHasKey(PaymentAdminKeys::PAYMENT_VIEW, $views);
        self::assertSame(DiscountAdminKeys::DISCOUNT_LIST_VIEW_TYPE, $views[DiscountAdminKeys::DISCOUNT_LIST_VIEW]->getType());
        self::assertFalse($views[DiscountAdminKeys::DISCOUNT_LIST_VIEW]->getOption('editable'));
        self::assertTrue($this->views()[DiscountAdminKeys::DISCOUNT_LIST_VIEW]->getOption('editable'));
        self::assertSame([], $this->toolbarActions($views[DiscountAdminKeys::DISCOUNT_EDIT_VIEW . '.details']));
    }

    public function testTheInboxOffersOnlyWhatThePermissionsAllow(): void
    {
        $inbox = FormAdminKeys::EDIT_VIEW . '.submissions';

        $view = $this->views()[$inbox];
        self::assertSame('yiggle_hive.inbox', $view->getType());
        self::assertTrue($view->getOption('exportable'));
        self::assertTrue($view->getOption('editable'));
        self::assertTrue($view->getOption('deletable'));

        self::assertFalse($this->views($this->denying(SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT))[$inbox]->getOption('exportable'));
        self::assertFalse($this->views($this->denying(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::DELETE))[$inbox]->getOption('deletable'));
        self::assertNotContains('yiggle_hive.export', $this->toolbarActions($this->views()[FormAdminKeys::EDIT_VIEW . '.details']));
    }

    public function testStepsAndFieldsSaveInTheSaveBarLikeEveryOtherTab(): void
    {
        $steps = $this->toolbarActions($this->views()[FormAdminKeys::EDIT_VIEW . '.steps']);

        self::assertContains('yiggle_hive.form_save_bar', $steps);
        self::assertNotContains('sulu_admin.save', $steps);
    }

    public function testAViewOnlyEditorIsOfferedNoActionThatWouldFail(): void
    {
        $views = $this->views($this->denying(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::EDIT));

        self::assertSame(['yiggle_hive.copy_form', 'sulu_admin.delete', 'yiggle_hive.form_preview'], $this->toolbarActions($views[FormAdminKeys::EDIT_VIEW . '.details']));
        self::assertSame(['yiggle_hive.copy_form', 'sulu_admin.delete', 'yiggle_hive.form_preview'], $this->toolbarActions($views[FormAdminKeys::EDIT_VIEW . '.steps']));
        self::assertNotContains('sulu_admin.save', $this->toolbarActions($views[FormAdminKeys::EDIT_VIEW . '.email']));

        $views = $this->views($this->denying(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::ADD));
        self::assertNull($views[FormAdminKeys::LIST_VIEW]->getOption('addView'), 'The forms workspace offers no add.');
        self::assertNotContains('yiggle_hive.copy_form', $this->toolbarActions($views[FormAdminKeys::EDIT_VIEW . '.details']));
        self::assertNotContains('yiggle_hive.test_mail', $this->toolbarActions($views[FormAdminKeys::EDIT_VIEW . '.email']));
    }

    public function testEveryListSaysWhatToDoWhenEmptyAndOffersAddOnlyToWhoMayAdd(): void
    {
        $lists = [
            ProcessingAdminKeys::VIEW . '.failed',
            ProcessingAdminKeys::VIEW . '.unconfirmed',
            DiscountAdminKeys::SERIES_EDIT_VIEW . '.codes',
        ];
        $views = $this->views();
        foreach ($lists as $list) {
            self::assertSame([EmptyListState::ADAPTER], $views[$list]->getOption('adapters'), $list);
            self::assertArrayHasKey('next', $views[$list]->getOption('adapterOptions')[EmptyListState::ADAPTER], $list);
        }

        self::assertSame(FormAdminKeys::LIST_VIEW_TYPE, $views[FormAdminKeys::LIST_VIEW]->getType(), 'The forms are a workspace with its own empty state.');
        self::assertSame(FormAdminKeys::ADD_VIEW, $views[FormAdminKeys::LIST_VIEW]->getOption('addView'));
    }

    public function testThePaymentTabNeedsTheEditPermission(): void
    {
        $security = $this->createStub(SecurityCheckerInterface::class);
        $security->method('hasPermission')->willReturnCallback(
            static fn (mixed $subject, string $permission): bool => $permission !== PermissionTypes::EDIT,
        );

        $views = $this->views($security);

        self::assertArrayHasKey(DiscountAdminKeys::DISCOUNT_LIST_VIEW, $views);
        self::assertArrayNotHasKey(PaymentAdminKeys::PAYMENT_VIEW, $views);
    }

    public function testANewFormAsksOnlyForTheTitleAndThenOpensTheEditView(): void
    {
        $add = $this->views()[FormAdminKeys::ADD_VIEW . '.details'];

        self::assertSame(FormAdminKeys::FORM_ADD, $add->getOption('formKey'));
        self::assertSame(FormAdminKeys::EDIT_VIEW, $add->getOption('editView'));
    }

    public function testSecurityContextsAreMergedInTheirFormerOrder(): void
    {
        $contexts = [];
        foreach ($this->admins($this->createStub(SecurityCheckerInterface::class)) as $admin) {
            $contexts = array_merge_recursive($contexts, $admin->getSecurityContexts());
        }

        self::assertSame([
            FormAdminPermissions::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::ADD, PermissionTypes::EDIT, PermissionTypes::DELETE, PermissionTypes::SECURITY],
            SubmissionAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT, PermissionTypes::DELETE],
            SubmissionAdminKeys::EXPORT_SECURITY_CONTEXT => [PermissionTypes::VIEW],
            WebhookAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
            PaymentAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
            OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
            OrderingAdminKeys::SALES_REPORT_SECURITY_CONTEXT => [PermissionTypes::VIEW],
            ProcessingAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT, PermissionTypes::DELETE],
            BrandAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
            InvoicingAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW],
        ], $contexts['Sulu']['Yiggle Hive']);
    }

    // Sulu's own admin and the Hive settings admin run before the slices' admins.
    private function navigation(SecurityCheckerInterface $security): NavigationItemCollection
    {
        $collection = new NavigationItemCollection();
        $collection->add(new NavigationItem(Admin::SETTINGS_NAVIGATION_ITEM));
        new HiveSettingsAdmin()->configureNavigationItems($collection);
        foreach ($this->admins($security) as $admin) {
            $admin->configureNavigationItems($collection);
        }

        return $collection;
    }

    /**
     * @return array<?string>
     */
    private function childViews(NavigationItemCollection $menu, string $item): array
    {
        $children = $menu->get($item)->getChildren();
        // Sulu shows them by position.
        usort($children, static fn (NavigationItem $a, NavigationItem $b): int => $a->getPosition() <=> $b->getPosition());

        return array_map(static fn (NavigationItem $child): ?string => $child->getView(), $children);
    }

    /**
     * @return list<Admin>
     */
    private function admins(SecurityCheckerInterface $security, ?ViewBuilderFactoryInterface $views = null): array
    {
        $views ??= $this->createStub(ViewBuilderFactoryInterface::class);
        $admins = [
            new ProcessingAdmin($views, $security),
            new UnconfirmedAdmin($views, $security),
            new BrandAdmin($views, $security),
            new PaymentAdmin($views, $security),
            new DiscountAdmin(new DiscountViews($views), $security),
            new OrderingAdmin($views, $security),
            new InvoicingAdmin($views, $security),
            new WebhookAdmin(),
            new SubmissionAdmin($views, $security),
            new FormAdmin($views, $security),
        ];
        usort($admins, static fn (Admin $a, Admin $b): int => $b::getPriority() <=> $a::getPriority());

        return $admins;
    }

    /**
     * @return array<string, View>
     */
    private function views(?SecurityCheckerInterface $security = null): array
    {
        $collection = new ViewCollection();
        foreach ($this->admins($security ?? new TestSecurityChecker(), new ViewBuilderFactory()) as $admin) {
            $admin->configureViews($collection);
        }

        $views = [];
        foreach ($collection->all() as $builder) {
            $view = $builder->getView();
            $views[$view->getName()] = $view;
        }

        return $views;
    }

    /**
     * As Sulu's ResourceTabs sorts them: by tabOrder (missing is 0), stable for equal values; the first one opens.
     *
     * @param array<string, View> $views
     * @return list<string>
     */
    private function tabsInSuluOrder(array $views, string $parent): array
    {
        $children = array_values(array_filter($views, static fn (View $view): bool => $view->getParent() === $parent));
        usort($children, static function (View $a, View $b): int {
            $order = static fn (View $view): int => \is_int($view->getOption('tabOrder')) ? $view->getOption('tabOrder') : 0;

            return $order($a) <=> $order($b);
        });

        return array_map(static fn (View $view): string => $view->getName(), $children);
    }

    /**
     * @return list<string>
     */
    private function toolbarActions(View $view): array
    {
        $actions = $view->getOption('toolbarActions');

        return array_map(
            static fn (ToolbarAction $action): string => $action->getType(),
            \is_array($actions) ? array_values($actions) : [],
        );
    }

    private function denying(string $context, string $denied = PermissionTypes::VIEW): SecurityCheckerInterface
    {
        $security = new TestSecurityChecker();
        $security->deny($context, $denied);

        return $security;
    }
}
