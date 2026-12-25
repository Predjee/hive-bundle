<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Infrastructure\Sulu\Admin\View\FormKindViews;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Shared\Application\Admin\NavigationPositions;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;

/**
 * *Sales > Checkout*: the checkout forms, with the rights and screens of every form.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class ShopAdmin extends Admin
{
    public const string NAVIGATION_CHECKOUT = 'yiggle_hive.shop.checkout.navigation';

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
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
        if (! $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }
        $checkout = new NavigationItem(self::NAVIGATION_CHECKOUT);
        $checkout->setPosition(NavigationPositions::CHECKOUT);
        $checkout->setView(FormKindViews::listView(CheckoutFormKind::KEY));
        $checkout->setChildViews([FormKindViews::addView(CheckoutFormKind::KEY), FormKindViews::addView(CheckoutFormKind::KEY) . '.details']);
        SalesNavigation::in($navigationItemCollection)->addChild($checkout);
    }
}
