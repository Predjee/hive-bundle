<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Returns\Application\Admin\ReturnsAdminKeys;
use Yiggle\Hive\Returns\Domain\Model\ReturnSettings;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordList;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordListTexts;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\ShopNavigation;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
final class ReturnsAdmin extends Admin
{
    /**
     * After the orders and order picking.
     */
    private const int POSITION = 8;

    /**
     * Before withdrawal, which it goes with.
     */
    private const int POSITION_SETTINGS = 48;

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly ViewBuilderFactoryInterface $views,
        private readonly ContentLocalesInterface $locales,
    ) {
    }

    /**
     * After the shop, whose menus it goes in.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return 3;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->canSeeOrders()) {
            SalesNavigation::in($navigationItemCollection)->addChild(self::item(ReturnsAdminKeys::NAVIGATION, ReturnsAdminKeys::LIST_VIEW, self::POSITION));
        }
        if ($this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            ShopNavigation::in($navigationItemCollection)->addChild(self::item(ReturnsAdminKeys::NAVIGATION_SETTINGS, ReturnsAdminKeys::SETTINGS_VIEW, self::POSITION_SETTINGS));
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->canSeeOrders()) {
            $texts = new RecordListTexts(ReturnsAdminKeys::NAVIGATION, 'yiggle_hive.returns.empty', 'yiggle_hive.returns.empty_next', 'yiggle_hive.returns.search');
            $viewCollection->add(RecordList::opening($this->views, ReturnsAdminKeys::LIST_VIEW, '/shop/returns', ReturnsAdminKeys::RESOURCE_KEY, $texts, ShopAdminKeys::ORDERS_VIEW)
                // The orders have the chosen one beside their list.
                ->setOption('opensAs', 'order'));
        }
        if ($this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $this->addSettings($viewCollection);
        }
    }

    /**
     * One record without a list, as the house style, with a text per language.
     */
    private function addSettings(ViewCollection $views): void
    {
        $views->add($this->views->createResourceTabViewBuilder(ReturnsAdminKeys::SETTINGS_VIEW, '/shop/return-settings/:locale')
            ->setResourceKey(ReturnsAdminKeys::RESOURCE_KEY_SETTINGS)
            ->setTitleProperty('')
            ->addLocales($this->locales->all())
            ->setAttributeDefault('locale', $this->locales->all()[0])
            ->setAttributeDefault('id', ReturnSettings::ID));
        $views->add(RecordDocument::of($this->views, ReturnsAdminKeys::SETTINGS_VIEW, ReturnsAdminKeys::RESOURCE_KEY_SETTINGS, $this->can(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::EDIT) ? [new ToolbarAction('sulu_admin.save')] : []));
    }

    private static function item(string $label, string $view, int $position): NavigationItem
    {
        $item = new NavigationItem($label);
        $item->setPosition($position);
        $item->setView($view);

        return $item;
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
