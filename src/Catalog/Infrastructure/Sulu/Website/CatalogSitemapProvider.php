<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Website;

use Sulu\Bundle\WebsiteBundle\Sitemap\AbstractSitemapProvider;
use Sulu\Bundle\WebsiteBundle\Sitemap\SitemapUrl;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;

/**
 * The product and category pages of every language of the host, for search engines; a product only where the website
 * shows it.
 *
 * @internal
 */
final class CatalogSitemapProvider extends AbstractSitemapProvider
{
    public function __construct(
        private readonly WebspaceManagerInterface $webspaces,
        private readonly ShownProductsQueryInterface $shown,
        private readonly CategoryRepositoryInterface $categories,
        private readonly CatalogUrlsInterface $urls,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
    }

    /**
     * @return list<SitemapUrl>
     */
    public function build($page, $scheme, $host): array
    {
        $urls = [];
        foreach ($this->webspaces->findPortalInformationsByHostIncludingSubdomains($host, $this->environment) as $portal) {
            $locale = $portal->getLocalization()?->getLocale();
            if ($locale !== null) {
                $urls = [...$urls, ...$this->urlsIn($locale, $scheme . '://' . $host)];
            }
        }

        return $urls;
    }

    /**
     * @return list<SitemapUrl>
     */
    private function urlsIn(string $locale, string $origin): array
    {
        $items = [
            ...array_map(static fn (array $row): array => [CatalogAdminKeys::RESOURCE_KEY_PRODUCTS, $row['id']], $this->shown->find($locale, null, false, [], null, 0)),
            ...array_map(static fn (Category $category): array => [CatalogAdminKeys::RESOURCE_KEY_CATEGORIES, $category->getId()], $this->categories->all()),
        ];
        $urls = [];
        foreach ($items as [$key, $id]) {
            $path = $this->urls->url($key, $id, $locale);
            if ($path !== null) {
                $urls[] = new SitemapUrl(str_starts_with($path, '/') ? $origin . $path : $path, $locale, $locale);
            }
        }

        return $urls;
    }

    public function getAlias(): string
    {
        return 'hive_catalog';
    }
}
