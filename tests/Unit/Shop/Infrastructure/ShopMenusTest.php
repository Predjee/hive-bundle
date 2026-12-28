<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Infrastructure;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\View;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountAdmin;
use Yiggle\Hive\Discount\Infrastructure\Sulu\Admin\DiscountViews;
use Yiggle\Hive\Form\Application\Admin\FormAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormKindScreens;
use Yiggle\Hive\Form\Application\Kind\FormKindNavigation;
use Yiggle\Hive\Form\Application\Kind\FormKindRegistry;
use Yiggle\Hive\Form\Application\Kind\FormKindWithScreenInterface;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormAdmin;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\FormKindAdmin;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Infrastructure\Sulu\Admin\ShopAdmin;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

/**
 * What was sold and how you sell are two menus, and the checkout is no form in a list.
 */
final class ShopMenusTest extends TestCase
{
    private const string KIND = 'checkout';

    public function testSalesAndShopEachHoldTheirOwn(): void
    {
        $menu = new NavigationItemCollection();
        $security = new TestSecurityChecker();
        $views = new ViewBuilderFactory();
        new ShopAdmin($security, [], $views)->configureNavigationItems($menu);
        new DiscountAdmin(new DiscountViews($views), $security)->configureNavigationItems($menu);

        self::assertSame([ShopAdminKeys::ORDERS_VIEW], $this->screens($menu, HiveAdminKeys::NAVIGATION_SALES));
        $shop = $this->screens($menu, HiveAdminKeys::NAVIGATION_SHOP);
        self::assertSame(FormKindScreens::listView(CheckoutFormKind::KEY), $shop[0]);
        self::assertContains(DiscountAdminKeys::DISCOUNT_LIST_VIEW, $shop);
    }

    public function testWhoSendsOrdersNeedsNoRightOnForms(): void
    {
        $menu = new NavigationItemCollection();
        $security = $this->createStub(SecurityCheckerInterface::class);
        $security->method('hasPermission')->willReturnCallback(static fn (mixed $subject): bool => $subject === SubmissionAdminKeys::SECURITY_CONTEXT);
        new ShopAdmin($security, [], new ViewBuilderFactory())->configureNavigationItems($menu);

        self::assertSame([ShopAdminKeys::ORDERS_VIEW], $this->screens($menu, HiveAdminKeys::NAVIGATION_SALES));
        self::assertFalse($menu->has(HiveAdminKeys::NAVIGATION_SHOP));
    }

    public function testTheCheckoutHasAScreenOfItsOwn(): void
    {
        $views = $this->views();
        $edit = FormKindScreens::editView(self::KIND);
        $list = $views[FormKindScreens::listView(self::KIND)];

        self::assertTrue($list->getOption('opensOnly'));
        self::assertSame($edit, $list->getOption('editView'));
        self::assertSame(FormKindScreens::allView(self::KIND), $views[$edit]->getOption('backView'));
        self::assertNull($views[FormKindScreens::allView(self::KIND)]->getOption('opensOnly'));

        // A tab of a module that is off is left out.
        $tabs = array_filter($views, static fn (View $view): bool => $view->getParent() === $edit);
        uasort($tabs, static fn (View $a, View $b): int => $a->getOption('tabOrder') <=> $b->getOption('tabOrder'));
        self::assertSame([$edit . '.steps', $edit . '.email', $edit . '.details'], array_keys($tabs));

        // The same tab as of a form, without the copy button.
        self::assertContains('yiggle_hive.copy_form', $this->actions($views[FormAdminKeys::SETTINGS_VIEW]));
        self::assertNotContains('yiggle_hive.copy_form', $this->actions($views[$edit . '.details']));
        self::assertContains('sulu_admin.save', $this->actions($views[$edit . '.details']));
        self::assertSame($views[FormAdminKeys::SETTINGS_VIEW]->getOption('formKey'), $views[$edit . '.details']->getOption('formKey'));
    }

    /**
     * @return list<?string>
     */
    private function screens(NavigationItemCollection $menu, string $item): array
    {
        $children = $menu->get($item)->getChildren();
        usort($children, static fn (NavigationItem $a, NavigationItem $b): int => $a->getPosition() <=> $b->getPosition());

        return array_map(static fn (NavigationItem $child): ?string => $child->getView(), $children);
    }

    /**
     * @return array<string>
     */
    private function actions(View $view): array
    {
        return array_map(static fn (ToolbarAction $action): string => $action->getType(), $view->getOption('toolbarActions'));
    }

    /**
     * @return array<string, View>
     */
    private function views(): array
    {
        $kind = $this->createStub(FormKindWithScreenInterface::class);
        $kind->method('label')->willReturn('Checkout');
        $kind->method('navigation')->willReturn(new FormKindNavigation('Checkout', inMenu: false));
        $kind->method('screenTabs')->willReturn(CheckoutFormKind::TABS);
        $kinds = new FormKindRegistry(new ServiceLocator([
            self::KIND => static fn (): FormKindWithScreenInterface => $kind,
        ]));
        $collection = new ViewCollection();
        $factory = new ViewBuilderFactory();
        new FormAdmin($factory, new TestSecurityChecker(), kinds: $kinds)->configureViews($collection);
        new FormKindAdmin($factory, $kinds)->configureViews($collection);
        $views = [];
        foreach ($collection->all() as $name => $builder) {
            $views[$name] = $builder->getView();
        }

        return $views;
    }
}
