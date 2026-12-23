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
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;

/**
 * *Catalogue > Products*: the list, the add form and a product with its details and variants, per locale.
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
        $save = $canEdit ? [new ToolbarAction('sulu_admin.save')] : [];
        $views->add($this->views->createListViewBuilder(CatalogAdminKeys::PRODUCTS_LIST_VIEW, '/catalog/products/:locale')
            ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
            ->setListKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
            ->setTitle('yiggle_hive.catalog.product.products')
            ->addListAdapters([EmptyListState::ADAPTER])
            ->addAdapterOptions(new EmptyListState('yiggle_hive.catalog.product.empty', 'yiggle_hive.catalog.product.empty_next', $canAdd ? 'yiggle_hive.catalog.product.add_first' : null)->adapterOptions())
            ->addLocales($locales)
            ->setDefaultLocale($locales[0])
            ->addToolbarActions([...($canAdd ? [new ToolbarAction('sulu_admin.add')] : []), ...$this->listActions($canEdit), ...$delete])
            ->setAddView(self::ADD)
            ->setEditView(self::EDIT)
            ->setOption('bulkEditView', self::BULK_EDIT)
            ->setOption('importView', self::IMPORT));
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
     * Changing many products at once and importing them, opened from the list.
     */
    private function manyAtOnce(ViewCollection $views): void
    {
        $views->add($this->views->createViewBuilder(self::BULK_EDIT, '/catalog/products/:locale/bulk-edit', CatalogAdminKeys::BULK_EDIT_VIEW_TYPE)
            ->setOption('formKey', CatalogAdminKeys::FORM_BULK_EDIT)
            ->setOption('listView', CatalogAdminKeys::PRODUCTS_LIST_VIEW));
        $views->add($this->views->createViewBuilder(self::IMPORT, '/catalog/products/:locale/import', CatalogAdminKeys::IMPORT_VIEW_TYPE)
            ->setOption('listView', CatalogAdminKeys::PRODUCTS_LIST_VIEW));
    }

    /**
     * @return list<ToolbarAction>
     */
    private function listActions(bool $canEdit): array
    {
        $export = [new ToolbarAction(CatalogAdminKeys::EXPORT_TOOLBAR_ACTION)];

        return $canEdit ? [new ToolbarAction(CatalogAdminKeys::BULK_EDIT_TOOLBAR_ACTION), new ToolbarAction(CatalogAdminKeys::IMPORT_TOOLBAR_ACTION), ...$export] : $export;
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
        $views->add($this->views->createFormViewBuilder(self::ADD . '.details', '/details')
            ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
            ->setFormKey(CatalogAdminKeys::FORM_PRODUCT_ADD)
            ->setTabTitle('sulu_admin.details')
            ->addToolbarActions($canAdd ? [new ToolbarAction('sulu_admin.save')] : [])
            ->setEditView(self::EDIT)
            ->setParent(self::ADD));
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
