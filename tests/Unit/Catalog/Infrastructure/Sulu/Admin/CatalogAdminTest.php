<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Admin;

use PHPUnit\Framework\TestCase;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\View;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactory;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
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

    public function testProductTypesAndPropertiesComeLastInTheCatalogue(): void
    {
        $navigation = $this->navigation([CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT, CatalogAdminKeys::SETUP_SECURITY_CONTEXT]);
        $children = $navigation->get(CatalogAdminKeys::NAVIGATION_CATALOG)->getChildren();
        usort($children, static fn (NavigationItem $a, NavigationItem $b): int => $a->getPosition() <=> $b->getPosition());

        self::assertSame(
            [CatalogAdminKeys::NAVIGATION_PRODUCTS, CatalogAdminKeys::NAVIGATION_CATEGORIES, CatalogAdminKeys::NAVIGATION_SETUP],
            array_map(static fn (NavigationItem $item): string => $item->getName(), $children),
        );
        self::assertSame([], $navigation->get(HiveAdminKeys::NAVIGATION_SETTINGS)->getChildren(), 'The setup is no Hive setting.');
    }

    /**
     * Sulu's router takes the first registered route whose pattern fits, so `/products/:locale/import` registered
     * after `/products/:locale/:id` opens a product with the id "import"; `/add` works because it comes first.
     */
    public function testNoScreenIsShadowedByAnotherRoute(): void
    {
        $paths = [];
        foreach ($this->views() as $view) {
            if ($view->getParent() === null) {
                $paths[$view->getName()] = $view->getPath();
            }
        }

        $shadowed = [];
        $order = array_flip(array_keys($paths));
        foreach ($paths as $name => $path) {
            foreach (\array_slice($paths, 0, $order[$name], true) as $other => $pattern) {
                $regex = '#^' . preg_replace('#:\w+#', '[^/]+', $pattern) . '$#';
                if ($other !== $name && ! str_contains($path, ':id') && str_contains($pattern, ':id') && preg_match($regex, (string) preg_replace('#:\w+#', 'x', $path)) === 1) {
                    $shadowed[] = $path . ' fits ' . $pattern;
                }
            }
        }

        self::assertSame([], $shadowed);
    }

    public function testEveryCatalogueRecordSavesInItsSaveBar(): void
    {
        $views = $this->views();
        $documents = array_filter($views, static fn (View $view): bool => $view->getType() === HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE);

        self::assertCount(9, $documents, 'Product add, category add and edit, and add and edit of the three setup lists.');
        self::assertSame(CatalogAdminKeys::FORM_PRODUCT_ADD, $views[CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.add.details']->getOption('formKey'));
        self::assertSame(CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit', $views[CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.add.details']->getOption('editView'));
        $actions = array_map(static fn (ToolbarAction $action): string => $action->getType(), $views[CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit.details']->getOption('toolbarActions'));
        self::assertContains(CatalogAdminKeys::SAVE_BAR_TOOLBAR_ACTION, $actions);
        self::assertNotContains('sulu_admin.save', $actions);
        self::assertSame(
            [CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit.details'],
            array_values(array_filter(array_keys($views), static fn (string $name): bool => str_starts_with($name, CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit.'))),
            'A product is one page; its variants and what other slices add are sections of it, not tabs (activity, from Sulu, comes with its bundle).',
        );
    }

    public function testProductsCategoriesAndTheSetupAreListsWhoseRowsOpenTheRecord(): void
    {
        $views = $this->views();

        self::assertSame(CatalogAdminKeys::PRODUCTS_VIEW_TYPE, $views[CatalogAdminKeys::PRODUCTS_LIST_VIEW]->getType());
        self::assertSame(CatalogAdminKeys::CATEGORIES_VIEW_TYPE, $views[CatalogAdminKeys::CATEGORIES_LIST_VIEW]->getType());
        foreach ([CatalogAdminKeys::PRODUCT_TYPES_LIST_VIEW, CatalogAdminKeys::PROPERTIES_LIST_VIEW, CatalogAdminKeys::TABS_LIST_VIEW] as $list) {
            self::assertSame(HiveAdminKeys::RECORD_LIST_VIEW_TYPE, $views[$list]->getType(), $list);
            self::assertSame($list . '.edit', $views[$list]->getOption('editView'), $list);
        }
        $category = array_map(static fn (ToolbarAction $action): string => $action->getType(), $views[CatalogAdminKeys::CATEGORIES_LIST_VIEW . '.edit.details']->getOption('toolbarActions'));
        self::assertSame(['sulu_admin.save', CatalogAdminKeys::CATEGORY_ADD_BELOW_TOOLBAR_ACTION, CatalogAdminKeys::CATEGORY_MOVE_TOOLBAR_ACTION, 'sulu_admin.delete'], $category, 'A category is moved and gets a category below it from its own page.');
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
        $navigation->add(new NavigationItem(HiveAdminKeys::NAVIGATION_SETTINGS));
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
     * Every catalogue view of an editor with every right, by name.
     *
     * @return array<string, View>
     */
    private function views(): array
    {
        $locales = $this->createStub(ContentLocalesInterface::class);
        $locales->method('all')->willReturn(['en']);
        $factory = new ViewBuilderFactory();
        $collection = new ViewCollection();
        new CatalogAdmin($this->security([CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, CatalogAdminKeys::CATEGORIES_SECURITY_CONTEXT, CatalogAdminKeys::SETUP_SECURITY_CONTEXT]), new CatalogSetupViews($factory, $locales), new ProductViews($factory, $locales), new CategoryViews($factory, $locales))->configureViews($collection);
        $views = [];
        foreach ($collection->all() as $builder) {
            $views[$builder->getName()] = $builder->getView();
        }

        return $views;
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
