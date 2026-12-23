<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin\CatalogAdmin;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

final class CatalogAdminTest extends TestCase
{
    public function testAnyCatalogueRightAddsTheCatalogueMenu(): void
    {
        $navigation = $this->navigation([CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT]);

        self::assertTrue($navigation->has(CatalogAdminKeys::NAVIGATION_CATALOG));
    }

    public function testWithoutACatalogueRightThereIsNoCatalogueMenu(): void
    {
        self::assertFalse($this->navigation([])->has(CatalogAdminKeys::NAVIGATION_CATALOG));
    }

    public function testProductsCategoriesAndSetupHaveTheirOwnRights(): void
    {
        $contexts = new CatalogAdmin($this->security([]))->getSecurityContexts()['Sulu'][HiveAdminKeys::SECURITY_GROUP];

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
        new CatalogAdmin($this->security($granted))->configureNavigationItems($navigation);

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
}
