<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Admin;

use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\PreviewBundle\SuluPreviewBundle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;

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
     * @param array<string, class-string> $bundles the kernel's bundles, for Sulu's preview, which a host may leave out
     */
    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
        private ?ActivityViewBuilderFactoryInterface $activity = null,
        #[Autowire(param: 'kernel.bundles')]
        private array $bundles = [],
    ) {
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return [CatalogAdminKeys::PRODUCTS_LIST_VIEW, self::ADD, self::ADD . '.details', self::EDIT, self::EDIT . '.details', self::BULK_EDIT, self::IMPORT, self::EDIT . '.activity'];
    }

    public function add(ViewCollection $views, bool $canAdd, bool $canEdit, bool $canDelete): void
    {
        $locales = $this->locales->all();
        $delete = $canDelete ? [new ToolbarAction('sulu_admin.delete')] : [];
        // The product's form depends on its type and on the tabs other slices add, so Sulu renders it; it saves in the
        // save bar like every Hive document.
        $save = $canEdit ? [new ToolbarAction(HiveAdminKeys::SAVE_BAR_ACTION)] : [];
        $this->list($views, $locales, $canAdd, $canEdit);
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
     * The products; a row opens the product. A view's option names each action the editor may take, or is null.
     *
     * @param list<string> $locales
     */
    private function list(ViewCollection $views, array $locales, bool $canAdd, bool $canEdit): void
    {
        $views->add($this->views->createViewBuilder(CatalogAdminKeys::PRODUCTS_LIST_VIEW, '/catalog/products/:locale', CatalogAdminKeys::PRODUCTS_VIEW_TYPE)
            ->setOption('locales', $locales)
            ->setOption('addView', $canAdd ? self::ADD : null)
            ->setOption('editView', self::EDIT)
            ->setOption('bulkEditView', $canEdit ? self::BULK_EDIT : null)
            ->setOption('importView', $canEdit ? self::IMPORT : null)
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
        $views->add(RecordDocument::of($this->views, self::ADD, CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $canAdd ? [new ToolbarAction('sulu_admin.save')] : [], self::EDIT)
            ->setOption('formKey', CatalogAdminKeys::FORM_PRODUCT_ADD));
    }

    /**
     * The product's one page: its details, its variants and what other slices add are sections of it.
     *
     * @param list<ToolbarAction> $actions
     */
    private function editTabs(ViewCollection $views, array $actions): void
    {
        $details = \in_array(SuluPreviewBundle::class, $this->bundles, true)
            ? $this->views->createPreviewFormViewBuilder(self::EDIT . '.details', '/details')
            : $this->views->createFormViewBuilder(self::EDIT . '.details', '/details');
        $views->add($details
            ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
            ->setFormKey(CatalogAdminKeys::FORM_PRODUCT)
            ->setTabTitle('sulu_admin.details')
            ->addRouterAttributesToFormMetadata(['id'])
            ->addToolbarActions($actions)
            ->setParent(self::EDIT));
    }
}
