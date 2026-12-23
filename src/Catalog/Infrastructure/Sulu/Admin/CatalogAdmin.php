<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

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
    ) {
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        foreach (self::CONTEXTS as $context) {
            if ($this->securityChecker->hasPermission($context, PermissionTypes::VIEW)) {
                CatalogNavigation::in($navigationItemCollection);

                return;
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
}
