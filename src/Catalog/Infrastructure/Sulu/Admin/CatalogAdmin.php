<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\NavigationPositions;

/**
 * Only registered with the catalogue enabled.
 *
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class CatalogAdmin extends Admin
{
    private const array CONTEXTS = [
        CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT,
        CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT,
        CatalogAdminKeys::SETUP_SECURITY_CONTEXT,
    ];

    public function __construct(
        private readonly SecurityCheckerInterface $securityChecker,
        private readonly CatalogSetupViews $setupViews,
        private readonly ProductViews $productViews,
        private readonly CategoryViews $categoryViews,
    ) {
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->can(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $products = new NavigationItem(CatalogAdminKeys::NAVIGATION_PRODUCTS);
            $products->setPosition(NavigationPositions::CATALOG_PRODUCTS);
            $products->setView(CatalogAdminKeys::PRODUCTS_LIST_VIEW);
            $products->setChildViews(ProductViews::names());
            CatalogNavigation::in($navigationItemCollection)->addChild($products);
        }
        if ($this->can(CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $categories = new NavigationItem(CatalogAdminKeys::NAVIGATION_CATEGORIES);
            $categories->setPosition(NavigationPositions::CATALOG_CATEGORIES);
            $categories->setView(CatalogAdminKeys::CATEGORIES_LIST_VIEW);
            CatalogNavigation::in($navigationItemCollection)->addChild($categories);
        }
        if ($this->can(CatalogAdminKeys::SETUP_SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $setup = new NavigationItem(CatalogAdminKeys::NAVIGATION_SETUP);
            $setup->setPosition(NavigationPositions::CATALOG_SETUP);
            $setup->setView(CatalogAdminKeys::SETUP_VIEW);
            $setup->setChildViews(CatalogSetupViews::names());
            CatalogNavigation::in($navigationItemCollection)->addChild($setup);
        }
    }

    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        foreach ([
            CatalogAdminKeys::SETUP_SECURITY_CONTEXT => $this->setupViews,
            CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT => $this->productViews,
            CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT => $this->categoryViews,
        ] as $context => $views) {
            if ($this->can($context, PermissionTypes::VIEW)) {
                $views->add($viewCollection, $this->can($context, PermissionTypes::ADD), $this->can($context, PermissionTypes::EDIT), $this->can($context, PermissionTypes::DELETE));
            }
        }
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        $permissions = [PermissionTypes::VIEW, PermissionTypes::ADD, PermissionTypes::EDIT, PermissionTypes::DELETE];

        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => array_fill_keys(self::CONTEXTS, $permissions),
            ],
        ];
    }

    private function can(string $context, string $permission): bool
    {
        return $this->securityChecker->hasPermission($context, $permission);
    }
}
