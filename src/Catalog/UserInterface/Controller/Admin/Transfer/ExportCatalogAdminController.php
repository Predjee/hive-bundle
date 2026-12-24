<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin\Transfer;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogColumns;
use Yiggle\Hive\Catalog\UserInterface\Controller\Admin\ContentLocale;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal The products the list shows, with the search and filters it has, in the chosen columns and languages.
 */
#[AsController]
final readonly class ExportCatalogAdminController
{
    public function __construct(
        private TransferFormats $formats,
        private CatalogColumns $columns,
        private ProductListSearch $list,
        private ContentLocalesInterface $locales,
        private CatalogExportDownload $download,
    ) {
    }

    #[Route(TransferFormats::PATH . 'export', name: 'hive_catalog_export', methods: ['GET'])]
    #[RequiresPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): StreamedResponse
    {
        $format = $this->formats->get($request->query->getString('format', 'csv'));
        $locales = TransferFormats::strings($request->query->all('locales')) ?: $this->locales->all();
        $columns = $this->columns->all($request->getLocale(), $locales);
        $wanted = TransferFormats::strings($request->query->all('columns'));
        $columns = $wanted === [] ? $columns : array_intersect_key($columns, array_flip($wanted));
        $search = trim($request->query->getString('search'));
        $ids = $this->list->ids(ContentLocale::of($request), $search === '' ? null : $search, ProductListFilter::fromList($request->query->all('filter')));

        return $this->download->send($format, $ids, $columns, $locales);
    }
}
