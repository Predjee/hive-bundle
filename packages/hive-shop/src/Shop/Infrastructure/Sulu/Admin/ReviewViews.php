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
 * *Sales > Reviews*: what customers wrote, and one of them to show, hide or answer.
 *
 * @internal
 */
final readonly class ReviewViews implements SettingsViewsInterface
{
    public const string EDIT = ShopAdminKeys::REVIEWS_LIST_VIEW . '.edit';

    public function __construct(
        private ViewBuilderFactoryInterface $views,
    ) {
    }

    #[\Override]
    public function add(ViewCollection $views, bool $canEdit): void
    {
        $texts = new RecordListTexts(ShopAdminKeys::NAVIGATION_REVIEWS, 'yiggle_hive.shop.review.empty', 'yiggle_hive.shop.review.empty_next', 'yiggle_hive.shop.review.search');
        $views->add(RecordList::of($this->views, ShopAdminKeys::REVIEWS_LIST_VIEW, '/shop/reviews', ShopAdminKeys::RESOURCE_KEY_REVIEWS, $texts, false));
        $views->add($this->views->createResourceTabViewBuilder(self::EDIT, '/shop/reviews/:id')
            ->setResourceKey(ShopAdminKeys::RESOURCE_KEY_REVIEWS)
            ->setBackView(ShopAdminKeys::REVIEWS_LIST_VIEW)
            ->setTitleProperty('title'));
        $views->add(RecordDocument::of($this->views, self::EDIT, ShopAdminKeys::RESOURCE_KEY_REVIEWS, $canEdit ? [new ToolbarAction('sulu_admin.save'), new ToolbarAction('sulu_admin.delete')] : []));
    }
}
