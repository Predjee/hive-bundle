<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Admin\SalesNavigation;
use Yiggle\Hive\Picking\Application\Admin\PickingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * *Sales > Order picking*. Its own permission, so whoever picks needs no other: they see what lies where and for whom, and no amounts.
 *
 * @internal
 */
final class PickingAdmin extends Admin
{
    /**
     * After the orders.
     */
    private const int POSITION = 7;

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly ViewBuilderFactoryInterface $views,
    ) {
    }

    /**
     * After the shop, which orders the permissions in the role editor.
     */
    #[\Override]
    public static function getPriority(): int
    {
        return 3;
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            $picking = new NavigationItem(PickingAdminKeys::NAVIGATION);
            $picking->setPosition(self::POSITION);
            $picking->setView(PickingAdminKeys::LIST_VIEW);
            $picking->setChildViews([PickingAdminKeys::ROUND_VIEW]);
            SalesNavigation::in($navigationItemCollection)->addChild($picking);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if ($this->can(PermissionTypes::VIEW)) {
            foreach ([
                PickingAdminKeys::LIST_VIEW => ['/shop/picking', PickingAdminKeys::LIST_VIEW_TYPE],
                PickingAdminKeys::ROUND_VIEW => ['/shop/picking/:id', PickingAdminKeys::ROUND_VIEW_TYPE],
            ] as $view => [$path, $type]) {
                $viewCollection->add($this->views->createViewBuilder($view, $path, $type)->setOption('editable', $this->can(PermissionTypes::EDIT)));
            }
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    PickingAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
                ],
            ],
        ];
    }

    private function can(string $permission): bool
    {
        return $this->securityChecker->hasPermission(PickingAdminKeys::SECURITY_CONTEXT, $permission);
    }
}
