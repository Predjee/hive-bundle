<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\ShopNavigation;

/**
 * Only registered with commerce enabled.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class DiscountAdmin extends Admin
{
    private const int POSITION = 20;

    private const array DISCOUNT_DETAIL_VIEWS = [
        DiscountAdminKeys::DISCOUNT_KIND_VIEW,
        DiscountAdminKeys::DISCOUNT_OPEN_VIEW,
        DiscountAdminKeys::DISCOUNT_ADD_VIEW,
        DiscountAdminKeys::DISCOUNT_ADD_VIEW . '.details',
        DiscountAdminKeys::DISCOUNT_EDIT_VIEW,
        DiscountAdminKeys::DISCOUNT_EDIT_VIEW . '.details',
        DiscountAdminKeys::SERIES_ADD_VIEW,
        DiscountAdminKeys::SERIES_ADD_VIEW . '.details',
        DiscountAdminKeys::SERIES_EDIT_VIEW,
        DiscountAdminKeys::SERIES_EDIT_VIEW . '.details',
        DiscountAdminKeys::SERIES_EDIT_VIEW . '.codes',
        DiscountAdminKeys::SERIES_CODE_EDIT_VIEW,
        DiscountAdminKeys::SERIES_CODE_EDIT_VIEW . '.details',
    ];

    public function __construct(
        private readonly DiscountViews $views,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    // Keeps its permissions in their place in the role editor.
    #[\Override]
    public static function getPriority(): int
    {
        return 10;
    }

    // The detail views do not share the list's path prefix, hence the child views.
    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if (! $this->canForm(PermissionTypes::VIEW) || ! $this->canPayment(PermissionTypes::VIEW)) {
            return;
        }

        $codes = new NavigationItem(DiscountAdminKeys::NAVIGATION_DISCOUNT_CODES);
        $codes->setPosition(self::POSITION);
        $codes->setView(DiscountAdminKeys::DISCOUNT_LIST_VIEW);
        $codes->setChildViews(self::DISCOUNT_DETAIL_VIEWS);
        // Beside the promotions when there is a shop.
        ShopNavigation::orSales($navigationItemCollection)->addChild($codes);
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $this->canForm(PermissionTypes::VIEW) || ! $this->canPayment(PermissionTypes::VIEW)) {
            return;
        }

        $this->views->add($viewCollection, $this->canPayment(PermissionTypes::EDIT));
    }

    private function canForm(string $permission): bool
    {
        return $this->securityChecker->hasPermission(FormAdminPermissions::SECURITY_CONTEXT, $permission);
    }

    private function canPayment(string $permission): bool
    {
        return $this->securityChecker->hasPermission(PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)
            && $this->securityChecker->hasPermission(PaymentAdminKeys::SECURITY_CONTEXT, $permission);
    }
}
