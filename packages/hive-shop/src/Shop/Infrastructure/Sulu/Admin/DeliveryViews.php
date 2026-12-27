<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordList;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordListTexts;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * *Sales > Delivery*: the list of methods and their add and edit form, per language.
 *
 * @internal
 */
final readonly class DeliveryViews implements SettingsViewsInterface
{
    public const string ADD = ShopAdminKeys::DELIVERY_LIST_VIEW . '.add';

    public const string EDIT = ShopAdminKeys::DELIVERY_LIST_VIEW . '.edit';

    private const string PATH = '/shop/delivery/:locale';

    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
    ) {
    }

    #[\Override]
    public function add(ViewCollection $views, bool $canEdit): void
    {
        $texts = new RecordListTexts(ShopAdminKeys::NAVIGATION_DELIVERY, 'yiggle_hive.shop.delivery.empty', 'yiggle_hive.shop.delivery.empty_next');
        $views->add(RecordList::of($this->views, ShopAdminKeys::DELIVERY_LIST_VIEW, '/shop/delivery', ShopAdminKeys::RESOURCE_KEY_DELIVERY, $texts, $canEdit, $this->locales->all()));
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
