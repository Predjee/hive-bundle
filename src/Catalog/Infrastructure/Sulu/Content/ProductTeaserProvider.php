<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Content;

use Sulu\Bundle\AdminBundle\Teaser\Configuration\TeaserConfiguration;
use Sulu\Bundle\AdminBundle\Teaser\Provider\TeaserProviderInterface;
use Sulu\Bundle\AdminBundle\Teaser\Teaser;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * A product as a teaser on a page: its name, its description for search engines, its picture and its page. A product
 * the website does not show gives no teaser.
 *
 * @internal
 */
final readonly class ProductTeaserProvider implements TeaserProviderInterface
{
    public function __construct(
        private ProductViewProviderInterface $views,
        private CatalogUrlsInterface $urls,
        private TranslatorInterface $translator,
    ) {
    }

    public function getConfiguration(): TeaserConfiguration
    {
        return new TeaserConfiguration(
            $this->translator->trans('yiggle_hive.catalog.product.products', [], 'admin'),
            CatalogAdminKeys::RESOURCE_KEY_PRODUCTS,
            'table',
            ['name'],
            $this->translator->trans('yiggle_hive.catalog.product.choose', [], 'admin'),
        );
    }

    /**
     * @param list<string> $ids
     *
     * @return list<Teaser>
     */
    public function find(array $ids, $locale): array
    {
        $teasers = [];
        foreach ($ids as $id) {
            $view = $this->views->product((string) $id, (string) $locale);
            $url = $view?->isShown() === true ? $this->urls->url(CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, (string) $id, (string) $locale) : null;
            if ($view === null || $url === null) {
                continue;
            }
            $teasers[] = new Teaser((string) $id, CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $locale, $view->name(), $view->seoDescription(), '', $url, $view->imageIds()[0] ?? null);
        }

        return $teasers;
    }
}
