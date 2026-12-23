<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\ProductListSearch;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogExport;
use Yiggle\Hive\Catalog\Application\Transfer\ImportPreview;

/**
 * What the transfer endpoints read with, beside the ones that change data.
 *
 * @internal
 */
final readonly class TransferServices
{
    public function __construct(
        public ProductListSearch $list,
        public CatalogExport $export,
        public ImportPreview $preview,
        public ContentLocalesInterface $locales,
        public ClockInterface $clock,
        private TranslatorInterface $translator,
    ) {
    }

    public function trans(string $key, Request $request): string
    {
        return $this->translator->trans('yiggle_hive.catalog.transfer.error.' . $key, [], 'admin', $request->getLocale());
    }
}
