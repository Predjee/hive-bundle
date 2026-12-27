<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Help;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Admin\ProductListView;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpLink;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpView;

/**
 * How many products are incomplete in the site's first language, and that the setup is not needed to add one.
 *
 * @internal
 */
final readonly class CatalogHelpFacts implements HelpFactsProviderInterface
{
    private const string KEY = 'yiggle_hive.help.facts.catalog.';

    public function __construct(
        private ProductListSearch $products,
        private ProductTypeRepositoryInterface $productTypes,
        private ContentLocalesInterface $locales,
    ) {
    }

    #[\Override]
    public function views(): array
    {
        return [new HelpView(CatalogAdminKeys::PRODUCTS_LIST_VIEW, CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT)];
    }

    #[\Override]
    public function facts(string $view, HelpSubject $subject): array
    {
        $locale = $this->locales->all()[0];
        $counts = $this->products->counts($locale, null, new ProductListFilter());

        return [
            HelpFact::of(self::KEY . 'incomplete', [
                'total' => $counts[ProductListView::All->value],
                'incomplete' => $counts[ProductListView::Incomplete->value],
                'locale' => $locale,
            ]),
            HelpFact::of(self::KEY . 'types', [
                'types' => \count($this->productTypes->all()),
            ])->withLink(new HelpLink(CatalogAdminKeys::SETUP_VIEW, CatalogAdminKeys::SETUP_SECURITY_CONTEXT, 'yiggle_hive.help.open.catalog_setup')),
        ];
    }
}
