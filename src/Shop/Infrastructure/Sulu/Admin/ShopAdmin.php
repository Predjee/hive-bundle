<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Application\Admin\FormKindScreens;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * *Sales > Orders*: every order of the shop, with the rights of the submissions it consists of. *Sales > Checkout* and
 * *Sales > Withdrawal*: forms, with the rights and screens of every form. *Sales > Delivery*: how goods get to the
 * customer, *Sales > Promotions*, *Sales > Price agreements*, *Sales > Reviews* and *Sales > Gift cards*, with the rights of the shop settings.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class ShopAdmin extends Admin
{
    /**
     * First under *Sales*: what a shop does every day; what is set up once comes after the invoices and discount codes.
     */
    private const int POSITION_ORDERS = 5;

    private const int POSITION_PROMOTIONS = 24;

    private const int POSITION_AGREEMENTS = 25;

    private const int POSITION_REVIEWS = 26;

    private const int POSITION_GIFT_CARDS = 27;

    private const int POSITION_WANTED = 28;

    private const int POSITION_CHECKOUT = 30;

    private const int POSITION_DELIVERY = 40;

    private const int POSITION_WITHDRAWAL = 50;

    public const string NAVIGATION_CHECKOUT = 'yiggle_hive.shop.checkout.navigation';

    public const string NAVIGATION_WITHDRAWAL = 'yiggle_hive.shop.withdrawal.navigation';

    /**
     * @param iterable<SettingsViewsInterface> $settings
     */
    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        #[AutowireIterator(SettingsViewsInterface::class)]
        private readonly iterable $settings,
        private readonly ViewBuilderFactoryInterface $views,
    ) {
    }

    /**
     * After the money admins, which order the permissions in the role editor.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return 4;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->canSeeOrders()) {
            $orders = new NavigationItem(ShopAdminKeys::NAVIGATION_ORDERS);
            $orders->setPosition(self::POSITION_ORDERS);
            $orders->setView(ShopAdminKeys::ORDERS_VIEW);
            SalesNavigation::in($navigationItemCollection)->addChild($orders);
        }
        if ($this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            self::addList($navigationItemCollection, ShopAdminKeys::NAVIGATION_PROMOTIONS, ShopAdminKeys::PROMOTIONS_LIST_VIEW, self::POSITION_PROMOTIONS);
            self::addList($navigationItemCollection, ShopAdminKeys::NAVIGATION_AGREEMENTS, ShopAdminKeys::AGREEMENTS_LIST_VIEW, self::POSITION_AGREEMENTS);
            self::addList($navigationItemCollection, ShopAdminKeys::NAVIGATION_REVIEWS, ShopAdminKeys::REVIEWS_LIST_VIEW, self::POSITION_REVIEWS);
            self::addList($navigationItemCollection, ShopAdminKeys::NAVIGATION_GIFT_CARDS, ShopAdminKeys::GIFT_CARDS_LIST_VIEW, self::POSITION_GIFT_CARDS);
            self::addList($navigationItemCollection, ShopAdminKeys::NAVIGATION_WANTED, ShopAdminKeys::WANTED_LIST_VIEW, self::POSITION_WANTED);
            self::addList($navigationItemCollection, ShopAdminKeys::NAVIGATION_DELIVERY, ShopAdminKeys::DELIVERY_LIST_VIEW, self::POSITION_DELIVERY);
        }
        if (! $this->can(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }
        self::addForms($navigationItemCollection, CheckoutFormKind::KEY, self::NAVIGATION_CHECKOUT, self::POSITION_CHECKOUT);
        self::addForms($navigationItemCollection, WithdrawalFormKind::KEY, self::NAVIGATION_WITHDRAWAL, self::POSITION_WITHDRAWAL);
    }

    private static function addList(NavigationItemCollection $navigation, string $label, string $view, int $position): void
    {
        $item = new NavigationItem($label);
        $item->setPosition($position);
        $item->setView($view);
        SalesNavigation::in($navigation)->addChild($item);
    }

    private static function addForms(NavigationItemCollection $navigation, string $kind, string $label, int $position): void
    {
        $item = new NavigationItem($label);
        $item->setPosition($position);
        $item->setView(FormKindScreens::listView($kind));
        $item->setChildViews([FormKindScreens::addView($kind), FormKindScreens::addView($kind) . '.details']);
        SalesNavigation::in($navigation)->addChild($item);
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->canSeeOrders()) {
            $viewCollection->add($this->views->createViewBuilder(ShopAdminKeys::ORDERS_VIEW, '/shop/orders', ShopAdminKeys::ORDERS_VIEW_TYPE)
                ->setOption('editable', $this->can(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)));
        }
        if ($this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $canEdit = $this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT);
            foreach ($this->settings as $screens) {
                $screens->add($viewCollection, $canEdit);
            }
        }
    }

    private function canSeeOrders(): bool
    {
        return $this->can(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW) && $this->can(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
    }

    private function can(string $context, string $permission): bool
    {
        return $this->securityChecker->hasPermission($context, $permission);
    }
}
