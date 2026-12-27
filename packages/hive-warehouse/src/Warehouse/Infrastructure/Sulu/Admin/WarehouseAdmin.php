<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogNavigation;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Warehouse\Application\Admin\WarehouseAdminKeys;

/**
 * *Catalogue > Warehouse*. Its own permission, so whoever works between the shelves needs no other.
 *
 * @internal
 */
final class WarehouseAdmin extends Admin
{
    /**
     * After the categories, before what is set up once.
     */
    private const int POSITION = 25;

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly ViewBuilderFactoryInterface $views,
    ) {
    }

    /**
     * After order picking, which orders the permissions in the role editor.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return 2;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            $warehouse = new NavigationItem(WarehouseAdminKeys::NAVIGATION);
            $warehouse->setPosition(self::POSITION);
            $warehouse->setView(WarehouseAdminKeys::VIEW);
            CatalogNavigation::in($navigationItemCollection)->addChild($warehouse);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            $viewCollection->add($this->views->createViewBuilder(WarehouseAdminKeys::VIEW, '/catalog/warehouse', WarehouseAdminKeys::VIEW_TYPE)->setOption('editable', $this->can(PermissionTypes::EDIT)));
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    WarehouseAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
                ],
            ],
        ];
    }

    private function can(string $permission): bool
    {
        return $this->securityChecker->hasPermission(WarehouseAdminKeys::SECURITY_CONTEXT, $permission);
    }
}
