<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin\Transfer;

use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogExport;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormatInterface;
use Yiggle\Hive\Catalog\Application\Transfer\TransferColumn;

/**
 * Written while it is sent, so a large catalogue never sits in memory.
 *
 * @internal
 */
final readonly class CatalogExportDownload
{
    public function __construct(
        private CatalogExport $export,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @param list<string> $ids
     * @param array<string, TransferColumn> $columns
     * @param list<string> $locales
     */
    public function send(CatalogFormatInterface $format, array $ids, array $columns, array $locales): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($format, $ids, $columns, $locales): void {
            $stream = fopen('php://output', 'w');
            \assert(\is_resource($stream));
            $this->export->write($format, $ids, $columns, $locales, $stream);
        });
        $response->headers->set('Content-Type', $format->mimeType() . '; charset=UTF-8');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'products-' . $this->clock->now()->format('Y-m-d') . '.' . $format::key()));

        return $response;
    }
}
