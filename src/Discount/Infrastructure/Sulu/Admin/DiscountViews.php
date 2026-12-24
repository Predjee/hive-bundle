<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Discount\Application\Admin\DiscountAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Shared\Application\Admin\HiveAdminKeys;

/**
 * The views of the discount codes and series, with the toolbar actions an editor who may change them gets.
 *
 * @internal
 */
final readonly class DiscountViews
{
    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
    ) {
    }

    public function add(ViewCollection $viewCollection, bool $canEdit): void
    {
        $this->addList($viewCollection, $canEdit);
        $this->addListRouting($viewCollection);
        $this->addCodes($viewCollection, $canEdit);
        $this->addSeries($viewCollection, $canEdit);
        $this->addSeriesCodes($viewCollection, $canEdit);
    }

    private function addList(ViewCollection $viewCollection, bool $canEdit): void
    {
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createListViewBuilder(DiscountAdminKeys::DISCOUNT_LIST_VIEW, '/discount-codes')
                ->setResourceKey(DiscountAdminKeys::RESOURCE_KEY_DISCOUNTS)
                ->setListKey(DiscountAdminKeys::LIST_KEY_DISCOUNTS)
                ->setTitle('yiggle_hive.commerce.discount_codes.title')
                ->addListAdapters([EmptyListState::ADAPTER])
                ->addAdapterOptions(new EmptyListState(
                    'yiggle_hive.commerce.discount_codes.empty',
                    'yiggle_hive.commerce.discount_codes.empty_next',
                    $canEdit ? 'yiggle_hive.commerce.discount_codes.add_first' : null,
                )->adapterOptions())
                ->addToolbarActions($canEdit ? [new ToolbarAction('sulu_admin.add'), new ToolbarAction('sulu_admin.delete')] : [])
                ->setAddView(DiscountAdminKeys::DISCOUNT_KIND_VIEW)
                ->setEditView(DiscountAdminKeys::DISCOUNT_OPEN_VIEW)
                ->disableColumnOptions()
        );
    }

    /**
     * One list holds both kinds: adding asks which kind, opening a row asks the server which kind it is.
     */
    private function addListRouting(ViewCollection $viewCollection): void
    {
        $kindViews = [
            'codeView' => DiscountAdminKeys::DISCOUNT_ADD_VIEW,
            'seriesView' => DiscountAdminKeys::SERIES_ADD_VIEW,
            'backView' => DiscountAdminKeys::DISCOUNT_LIST_VIEW,
        ];
        $openViews = [
            'resourceKey' => DiscountAdminKeys::RESOURCE_KEY_DISCOUNTS,
            'codeView' => DiscountAdminKeys::DISCOUNT_EDIT_VIEW,
            'seriesView' => DiscountAdminKeys::SERIES_EDIT_VIEW,
            'backView' => DiscountAdminKeys::DISCOUNT_LIST_VIEW,
        ];

        foreach ([
            [DiscountAdminKeys::DISCOUNT_KIND_VIEW, '/discounts/add', $kindViews],
            [DiscountAdminKeys::DISCOUNT_OPEN_VIEW, '/discounts/:id', $openViews],
        ] as [$view, $path, $options]) {
            $builder = $this->viewBuilderFactory->createViewBuilder($view, $path, $view);
            foreach ($options as $name => $value) {
                $builder->setOption($name, $value);
            }
            $viewCollection->add($builder);
        }
    }

    private function addCodes(ViewCollection $viewCollection, bool $canEdit): void
    {
        foreach ([
            DiscountAdminKeys::DISCOUNT_ADD_VIEW => '/discount-codes/add',
            DiscountAdminKeys::DISCOUNT_EDIT_VIEW => '/discount-codes/:id',
        ] as $view => $path) {
            $viewCollection->add($this->tabs($view, $path, DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_CODES, 'code'));

            $actions = $canEdit ? [new ToolbarAction('sulu_admin.save')] : [];
            if ($view === DiscountAdminKeys::DISCOUNT_EDIT_VIEW && $canEdit) {
                $actions[] = new ToolbarAction('sulu_admin.delete');
            }

            $viewCollection->add($this->document(
                $view . '.details',
                DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_CODES,
                DiscountAdminKeys::FORM_DISCOUNT_CODE,
                $actions,
                $view,
                $view === DiscountAdminKeys::DISCOUNT_ADD_VIEW ? DiscountAdminKeys::DISCOUNT_EDIT_VIEW : null,
            ));
        }
    }

    private function addSeries(ViewCollection $viewCollection, bool $canEdit): void
    {
        foreach ([
            DiscountAdminKeys::SERIES_ADD_VIEW => ['/discount-code-series/add', DiscountAdminKeys::FORM_DISCOUNT_SERIES_ADD],
            DiscountAdminKeys::SERIES_EDIT_VIEW => ['/discount-code-series/:id', DiscountAdminKeys::FORM_DISCOUNT_SERIES],
        ] as $view => [$path, $formKey]) {
            $viewCollection->add($this->tabs($view, $path, DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_SERIES, 'name'));

            $viewCollection->add($this->document(
                $view . '.details',
                DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_SERIES,
                $formKey,
                self::seriesActions($view, $canEdit),
                $view,
                $view === DiscountAdminKeys::SERIES_ADD_VIEW ? DiscountAdminKeys::SERIES_EDIT_VIEW : null,
            ));
        }
    }

    /**
     * A saved series can be deleted and its codes downloaded; downloading only needs view.
     *
     * @return list<ToolbarAction>
     */
    private static function seriesActions(string $view, bool $canEdit): array
    {
        $actions = $canEdit ? [new ToolbarAction('sulu_admin.save')] : [];
        if ($view !== DiscountAdminKeys::SERIES_EDIT_VIEW) {
            return $actions;
        }

        return [...$actions, ...($canEdit ? [new ToolbarAction('sulu_admin.delete')] : []), new ToolbarAction(DiscountAdminKeys::DOWNLOAD_CODES_ACTION)];
    }

    private function addSeriesCodes(ViewCollection $viewCollection, bool $canEdit): void
    {
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createListViewBuilder(DiscountAdminKeys::SERIES_EDIT_VIEW . '.codes', '/codes')
                ->setResourceKey(DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_CODES)
                ->setListKey(DiscountAdminKeys::LIST_KEY_SERIES_CODES)
                ->setTabTitle('yiggle_hive.commerce.discount_series.codes')
                ->addListAdapters([EmptyListState::ADAPTER])
                ->addAdapterOptions(new EmptyListState('yiggle_hive.commerce.discount_series.codes_empty', 'yiggle_hive.commerce.discount_series.codes_empty_next')->adapterOptions())
                ->addResourceStorePropertiesToListRequest([
                    'id' => 'series',
                ])
                ->setEditView(DiscountAdminKeys::SERIES_CODE_EDIT_VIEW)
                ->disableSelection()
                ->disableColumnOptions()
                ->setParent(DiscountAdminKeys::SERIES_EDIT_VIEW)
        );

        $viewCollection->add($this->tabs(DiscountAdminKeys::SERIES_CODE_EDIT_VIEW, '/discount-series-codes/:id', DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_CODES, 'code'));
        $viewCollection->add($this->document(
            DiscountAdminKeys::SERIES_CODE_EDIT_VIEW . '.details',
            DiscountAdminKeys::RESOURCE_KEY_DISCOUNT_CODES,
            DiscountAdminKeys::FORM_SERIES_CODE,
            $canEdit ? [new ToolbarAction('sulu_admin.save')] : [],
            DiscountAdminKeys::SERIES_CODE_EDIT_VIEW,
        ));
    }

    private function tabs(string $view, string $path, string $resourceKey, string $titleProperty): ViewBuilderInterface
    {
        return $this->viewBuilderFactory
            ->createViewBuilder($view, $path, 'sulu_admin.resource_tabs')
            ->setOption('resourceKey', $resourceKey)
            ->setOption('backView', DiscountAdminKeys::DISCOUNT_LIST_VIEW)
            ->setOption('titleProperty', $titleProperty);
    }

    /**
     * An add view opens `$editView` once saved.
     *
     * @param list<ToolbarAction> $toolbarActions
     */
    private function document(string $name, string $resourceKey, string $formKey, array $toolbarActions, string $parent, ?string $editView = null): ViewBuilderInterface
    {
        $builder = $this->viewBuilderFactory
            ->createViewBuilder($name, '/details', HiveAdminKeys::SETTINGS_DOCUMENT_VIEW_TYPE)
            ->setOption('tabTitle', 'sulu_admin.details')
            ->setOption('resourceKey', $resourceKey)
            ->setOption('formKey', $formKey)
            ->setOption('toolbarActions', $toolbarActions)
            ->setParent($parent);

        return $editView === null ? $builder : $builder->setOption('editView', $editView);
    }
}
