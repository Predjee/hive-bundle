<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Admin;

use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Yiggle\Hive\Catalog\Application\Admin\CatalogScreens;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordList;
use Yiggle\Hive\Shared\Infrastructure\Sulu\Admin\RecordListTexts;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;

/**
 * *Sales > Waiting for stock*; a row opens the product.
 *
 * @internal
 */
final readonly class WantedViews implements SettingsViewsInterface
{
    public function __construct(
        private ViewBuilderFactoryInterface $views,
        private ContentLocalesInterface $locales,
    ) {
    }

    #[\Override]
    public function add(ViewCollection $views, bool $canEdit): void
    {
        $views->add(RecordList::opening($this->views, ShopAdminKeys::WANTED_LIST_VIEW, '/shop/wanted', ShopAdminKeys::RESOURCE_KEY_WANTED, new RecordListTexts(ShopAdminKeys::NAVIGATION_WANTED, 'yiggle_hive.shop.wanted.empty', 'yiggle_hive.shop.wanted.empty_next'), CatalogScreens::PRODUCT, $this->locales->all()));
    }
}
