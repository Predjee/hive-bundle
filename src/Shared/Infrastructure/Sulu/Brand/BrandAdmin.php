<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Brand;

use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\NavigationPositions;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;

/**
 * @internal
 */
#[AutoconfigureTag('sulu.admin')]
final class BrandAdmin extends Admin
{
    public function __construct(
        private readonly ViewBuilderFactoryInterface $viewBuilderFactory,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[\Override]
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if (! $this->can(PermissionTypes::VIEW)) {
            return;
        }

        $houseStyle = new NavigationItem(BrandAdminKeys::NAVIGATION);
        $houseStyle->setPosition(NavigationPositions::HOUSE_STYLE);
        $houseStyle->setView(BrandAdminKeys::VIEW);
        $navigationItemCollection->get(HiveAdminKeys::NAVIGATION_SETTINGS)->addChild($houseStyle);
    }

    /**
     * One record without a list: the id is a route default, so the navigation item opens it directly.
     */
    #[\Override]
    public function configureViews(ViewCollection $viewCollection): void
    {
        if (! $this->can(PermissionTypes::VIEW)) {
            return;
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(BrandAdminKeys::VIEW, '/house-style')
                ->setResourceKey(BrandAdminKeys::RESOURCE_KEY)
                ->setTitleProperty('')
                ->setAttributeDefault('id', HouseStyle::ID)
        );
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(BrandAdminKeys::VIEW . '.details', '/details', HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE)
                ->setOption('tabTitle', 'yiggle_hive.brand.house_style.title')
                ->setOption('resourceKey', BrandAdminKeys::RESOURCE_KEY)
                ->setOption('formKey', BrandAdminKeys::FORM_KEY)
                ->setOption('toolbarActions', $this->can(PermissionTypes::EDIT) ? [new ToolbarAction('sulu_admin.save')] : [])
                ->setParent(BrandAdminKeys::VIEW)
        );
    }

    #[\Override]
    public function getSecurityContexts(): array
    {
        return [
            'Sulu' => [
                HiveAdminKeys::SECURITY_GROUP => [
                    BrandAdminKeys::SECURITY_CONTEXT => [PermissionTypes::VIEW, PermissionTypes::EDIT],
                ],
            ],
        ];
    }

    private function can(string $permission): bool
    {
        return $this->securityChecker->hasPermission(BrandAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)
            && $this->securityChecker->hasPermission(BrandAdminKeys::SECURITY_CONTEXT, $permission);
    }
}
