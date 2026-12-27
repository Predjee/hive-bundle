<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordDocument;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordList;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordListTexts;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * *Sales > Gift cards*: the list and the form to make or look at one.
 *
 * @internal
 */
final readonly class GiftCardViews implements SettingsViewsInterface
{
    public const string ADD = ShopAdminKeys::GIFT_CARDS_LIST_VIEW . '.add';

    public const string EDIT = ShopAdminKeys::GIFT_CARDS_LIST_VIEW . '.edit';

    private const string PATH = '/shop/gift-cards';

    public function __construct(
        private ViewBuilderFactoryInterface $views,
    ) {
    }

    #[\Override]
    public function add(ViewCollection $views, bool $canEdit): void
    {
        $texts = new RecordListTexts(ShopAdminKeys::NAVIGATION_GIFT_CARDS, 'yiggle_hive.shop.gift_card.empty', 'yiggle_hive.shop.gift_card.empty_next', 'yiggle_hive.shop.gift_card.search');
        $views->add(RecordList::of($this->views, ShopAdminKeys::GIFT_CARDS_LIST_VIEW, self::PATH, ShopAdminKeys::RESOURCE_KEY_GIFT_CARDS, $texts, $canEdit));
        $save = $canEdit ? [new ToolbarAction('sulu_admin.save')] : [];
        $this->form($views, self::ADD, self::PATH . '/add', $save);
        $this->form($views, self::EDIT, self::PATH . '/:id', $save);
    }

    /**
     * @param list<ToolbarAction> $actions
     */
    private function form(ViewCollection $views, string $view, string $path, array $actions): void
    {
        $views->add($this->views->createResourceTabViewBuilder($view, $path)
            ->setResourceKey(ShopAdminKeys::RESOURCE_KEY_GIFT_CARDS)
            ->setBackView(ShopAdminKeys::GIFT_CARDS_LIST_VIEW)
            ->setTitleProperty('code'));
        $views->add(RecordDocument::of($this->views, $view, ShopAdminKeys::RESOURCE_KEY_GIFT_CARDS, $actions, $view === self::ADD ? self::EDIT : null));
    }
}
