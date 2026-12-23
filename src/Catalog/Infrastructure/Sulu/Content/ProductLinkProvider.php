<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Content;

use Sulu\Bundle\MarkupBundle\Markup\Link\LinkConfigurationBuilder;
use Sulu\Bundle\MarkupBundle\Markup\Link\LinkItem;
use Sulu\Bundle\MarkupBundle\Markup\Link\LinkProviderInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * Lets editors link to a product from the text editor; a product the website does not show is not linked.
 *
 * @internal
 */
final readonly class ProductLinkProvider implements LinkProviderInterface
{
    public function __construct(
        private ProductViewProviderInterface $views,
        private CatalogUrlsInterface $urls,
        private TranslatorInterface $translator,
    ) {
    }

    public function getConfigurationBuilder(): LinkConfigurationBuilder
    {
        return LinkConfigurationBuilder::create()
            ->setTitle($this->translator->trans('yiggle_hive.catalog.product.products', [], 'admin'))
            ->setResourceKey(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS)
            ->setListAdapter('table')
            ->setDisplayProperties(['name'])
            ->setOverlayTitle($this->translator->trans('yiggle_hive.catalog.product.choose', [], 'admin'))
            ->setEmptyText($this->translator->trans('yiggle_hive.catalog.product.none_chosen', [], 'admin'))
            ->setIcon('su-tag');
    }

    /**
     * @param list<string> $hrefs
     *
     * @return list<LinkItem>
     */
    public function preload(array $hrefs, string $locale, bool $published = true): iterable
    {
        $items = [];
        foreach ($hrefs as $id) {
            $view = $this->views->product($id, $locale);
            $url = $view?->isShown() === true ? $this->urls->url(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $id, $locale) : null;
            if ($view !== null && $url !== null) {
                $items[] = new LinkItem($id, $view->name(), $url, true);
            }
        }

        return $items;
    }
}
