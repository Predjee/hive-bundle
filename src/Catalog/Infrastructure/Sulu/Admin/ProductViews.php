<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\Admin\ProductTabInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * *Catalogue > Products*: the workspace, the add form and a product with its details and variants, per locale.
 *
 * @internal
 */
final readonly class ProductViews
{
    private const string ADD = CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.add';

    private const string EDIT = CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.edit';

    private const string BULK_EDIT = CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.bulk_edit';

    private const string IMPORT = CatalogAdminKeys::PRODUCTS_LIST_VIEW . '.import';

    /**
     * @param iterable<ProductTabInterface> $tabs
     */
    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
        private ?ActivityViewBuilderFactoryInterface $activity = null,
        #[AutowireIterator(ProductTabInterface::TAG)]
        private iterable $tabs = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return [CatalogAdminKeys::PRODUCTS_LIST_VIEW, self::ADD, self::ADD . '.details', self::EDIT, self::EDIT . '.details', self::EDIT . '.variants', self::EDIT . '.generate', self::BULK_EDIT, self::IMPORT, self::EDIT . '.activity'];
    }

    public function add(ViewCollection $views, bool $canAdd, bool $canEdit, bool $canDelete): void
    {
        $locales = $this->locales->all();
        $delete = $canDelete ? [new ToolbarAction('sulu_admin.delete')] : [];
        // The product's form depends on its type and on the tabs other slices add, so Sulu renders it; it saves in the
        // save bar like every Hive document.
        $save = $canEdit ? [new ToolbarAction(HiveAdminKeys::SAVE_BAR_ACTION)] : [];
        $this->workspace($views, $locales, $canAdd, $canEdit, $canDelete);
        $this->forms($views, $locales, $canAdd);
        if ($canEdit) {
            $this->manyAtOnce($views);
        }
        $this->editTabs($views, [...$save, ...($canAdd ? [new ToolbarAction(CatalogAdminKeys::COPY_TOOLBAR_ACTION)] : []), ...($canEdit ? [new ToolbarAction(CatalogAdminKeys::COPY_LANGUAGE_TOOLBAR_ACTION)] : []), ...$delete]);
        if ($this->activity !== null) {
            $views->add($this->activity->createActivityListViewBuilder(self::EDIT . '.activity', '/activities', CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)->setParent(self::EDIT));
        }
    }

    /**
     * The products beside the chosen one; a view's option names each action the editor may take, or is null.
     *
     * @param list<string> $locales
     */
    private function workspace(ViewCollection $views, array $locales, bool $canAdd, bool $canEdit, bool $canDelete): void
    {
        $views->add($this->views->createViewBuilder(CatalogAdminKeys::PRODUCTS_LIST_VIEW, '/catalog/products/:locale', CatalogAdminKeys::PRODUCTS_VIEW_TYPE)
            ->setOption('locales', $locales)
            ->setOption('addView', $canAdd ? self::ADD : null)
            ->setOption('editView', self::EDIT)
            ->setOption('bulkEditView', $canEdit ? self::BULK_EDIT : null)
            ->setOption('importView', $canEdit ? self::IMPORT : null)
            ->setOption('deletable', $canDelete)
            ->setAttributeDefault('locale', $locales[0]));
    }

    /**
     * Changing many products at once and importing them, opened from the list.
     */
    private function manyAtOnce(ViewCollection $views): void
    {
        $views->add($this->views->createViewBuilder(self::BULK_EDIT, '/catalog/change-products/:locale', CatalogAdminKeys::BULK_EDIT_VIEW_TYPE)
            ->setOption('formKey', CatalogAdminKeys::FORM_BULK_EDIT)
            ->setOption('listView', CatalogAdminKeys::PRODUCTS_LIST_VIEW));
        $views->add($this->views->createViewBuilder(self::IMPORT, '/catalog/import-products/:locale', CatalogAdminKeys::IMPORT_VIEW_TYPE)
            ->setOption('listView', CatalogAdminKeys::PRODUCTS_LIST_VIEW));
    }

    /**
     * @param list<string> $locales
     */
    private function forms(ViewCollection $views, array $locales, bool $canAdd): void
    {
        foreach ([
            self::ADD => '/catalog/products/:locale/add',
            self::EDIT => '/catalog/products/:locale/:id',
        ] as $view => $path) {
            $views->add($this->views->createResourceTabViewBuilder($view, $path)
                ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
                ->addLocales($locales)
                ->setBackView(CatalogAdminKeys::PRODUCTS_LIST_VIEW)
                ->setTitleProperty(ProductFormData::field(Attribute::NAME)));
        }
        $views->add(CatalogDocument::of($this->views, self::ADD, CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $canAdd ? [new ToolbarAction('sulu_admin.save')] : [], self::EDIT)
            ->setOption('formKey', CatalogAdminKeys::FORM_PRODUCT_ADD));
    }

    /**
     * Details, variants for a type that has them, and every tab another slice adds.
     *
     * @param list<ToolbarAction> $actions
     */
    private function editTabs(ViewCollection $views, array $actions): void
    {
        $views->add($this->views->createViewBuilder(self::EDIT . '.generate', '/variants-generate', CatalogAdminKeys::VARIANTS_VIEW_TYPE)
            ->setOption('tabTitle', 'yiggle_hive.catalog.variants.tab')
            ->setOption('tabCondition', 'hasVariants == true')
            ->setOption('tabOrder', 15)
            ->setParent(self::EDIT));
        $tabs = [['details', CatalogAdminKeys::FORM_PRODUCT, 'sulu_admin.details', null], ['variants', CatalogAdminKeys::FORM_PRODUCT_VARIANTS, 'yiggle_hive.catalog.product.variants', 'hasVariants == true']];
        foreach ($this->tabs as $tab) {
            $tabs[] = [$tab::key(), $tab::key(), $tab->title(), null];
        }
        foreach ($tabs as [$tab, $formKey, $title, $condition]) {
            $form = $this->views->createFormViewBuilder(self::EDIT . '.' . $tab, '/' . $tab)
                ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
                ->setFormKey($formKey)
                ->setTabTitle($title)
                ->addRouterAttributesToFormMetadata(['id'])
                ->addToolbarActions($actions);
            if ($condition !== null) {
                $form->setTabCondition($condition);
            }
            $views->add($form->setParent(self::EDIT));
        }
    }
}
