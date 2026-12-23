<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogAdmin;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogSetupViews;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CategoryViews;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\ProductViews;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

final class CatalogAdminTest extends TestCase
{
    public function testTheProductsRightAddsProductsToTheCatalogueMenu(): void
    {
        $navigation = $this->navigation([CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT]);

        self::assertSame([CatalogAdminKeys::NAVIGATION_PRODUCTS], array_map(static fn (NavigationItem $item): string => $item->getName(), $navigation->get(CatalogAdminKeys::NAVIGATION_CATALOG)->getChildren()));
    }

    public function testTheCategoriesRightAddsCategoriesToTheCatalogueMenu(): void
    {
        $navigation = $this->navigation([CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT]);

        self::assertSame([CatalogAdminKeys::NAVIGATION_CATEGORIES], array_map(static fn (NavigationItem $item): string => $item->getName(), $navigation->get(CatalogAdminKeys::NAVIGATION_CATALOG)->getChildren()));
    }

    public function testWithoutACatalogueRightThereIsNoCatalogueMenu(): void
    {
        self::assertFalse($this->navigation([])->has(CatalogAdminKeys::NAVIGATION_CATALOG));
    }

    public function testTheSetupRightAddsTheCatalogueToTheSettings(): void
    {
        $settings = $this->navigation([CatalogAdminKeys::SETUP_SECURITY_CONTEXT])->get(Admin::SETTINGS_NAVIGATION_ITEM);
        $without = $this->navigation([CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT])->get(Admin::SETTINGS_NAVIGATION_ITEM);

        self::assertSame([CatalogAdminKeys::NAVIGATION_SETUP], array_map(static fn (NavigationItem $item): string => $item->getName(), $settings->getChildren()));
        self::assertSame([], $without->getChildren());
    }

    public function testProductsCategoriesAndSetupHaveTheirOwnRights(): void
    {
        $contexts = $this->admin([])->getSecurityContexts()['Sulu'][HiveAdminKeys::SECURITY_GROUP];

        self::assertSame([
            CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT,
            CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT,
            CatalogAdminKeys::SETUP_SECURITY_CONTEXT,
        ], array_keys($contexts));
        self::assertContains(PermissionTypes::DELETE, $contexts[CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT]);
    }

    /**
     * @param list<string> $granted
     */
    private function navigation(array $granted): NavigationItemCollection
    {
        $navigation = new NavigationItemCollection();
        $navigation->add(new NavigationItem(Admin::SETTINGS_NAVIGATION_ITEM));
        $this->admin($granted)->configureNavigationItems($navigation);

        return $navigation;
    }

    /**
     * @param list<string> $granted
     */
    private function security(array $granted): SecurityCheckerInterface
    {
        $security = $this->createStub(SecurityCheckerInterface::class);
        $security->method('hasPermission')->willReturnCallback(
            static fn (mixed $subject): bool => \in_array($subject, $granted, true),
        );

        return $security;
    }

    /**
     * @param list<string> $granted
     */
    private function admin(array $granted): CatalogAdmin
    {
        $views = $this->createStub(ViewBuilderFactoryInterface::class);
        $locales = $this->createStub(ContentLocalesInterface::class);

        return new CatalogAdmin($this->security($granted), new CatalogSetupViews($views, $locales), new ProductViews($views, $locales), new CategoryViews($views, $locales));
    }
}
