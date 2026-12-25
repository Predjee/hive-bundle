<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Shared\Application\Admin\EmptyListState;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * *Sales > Delivery*: the list of methods and their add and edit form, per language.
 *
 * @internal
 */
final readonly class DeliveryViews
{
    public const string ADD = ShopAdminKeys::DELIVERY_LIST_VIEW . '.add';

    public const string EDIT = ShopAdminKeys::DELIVERY_LIST_VIEW . '.edit';

    private const string PATH = '/shop/delivery/:locale';

    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
    ) {
    }

    public function add(ViewCollection $views, bool $canEdit): void
    {
        $locales = $this->locales->all();
        $list = $this->views->createListViewBuilder(ShopAdminKeys::DELIVERY_LIST_VIEW, self::PATH)
            ->setResourceKey(ShopAdminKeys::RESOURCE_KEY_DELIVERY)
            ->setListKey(ShopAdminKeys::RESOURCE_KEY_DELIVERY)
            ->setTitle(ShopAdminKeys::NAVIGATION_DELIVERY)
            ->addListAdapters([EmptyListState::ADAPTER])
            ->addAdapterOptions(new EmptyListState('yiggle_hive.shop.delivery.empty', 'yiggle_hive.shop.delivery.empty_next')->adapterOptions())
            ->addLocales($locales)
            ->setDefaultLocale($locales[0])
            ->setEditView(self::EDIT)
            ->disableSearching()
            ->disableSelection()
            ->disableColumnOptions();
        $views->add($canEdit ? $list->setAddView(self::ADD)->addToolbarActions([new ToolbarAction('sulu_admin.add')]) : $list);
        $save = $canEdit ? [new ToolbarAction('sulu_admin.save')] : [];
        $this->form($views, self::ADD, self::PATH . '/add', $save);
        $this->form($views, self::EDIT, self::PATH . '/:id', $canEdit ? [...$save, new ToolbarAction('sulu_admin.delete')] : []);
    }

    /**
     * @param list<ToolbarAction> $actions
     */
    private function form(ViewCollection $views, string $view, string $path, array $actions): void
    {
        $views->add($this->views->createResourceTabViewBuilder($view, $path)
            ->setResourceKey(ShopAdminKeys::RESOURCE_KEY_DELIVERY)
            ->addLocales($this->locales->all())
            ->setBackView(ShopAdminKeys::DELIVERY_LIST_VIEW)
            ->setTitleProperty('name'));
        $views->add(RecordDocument::of($this->views, $view, ShopAdminKeys::RESOURCE_KEY_DELIVERY, $actions, $view === self::ADD ? self::EDIT : null));
    }
}
