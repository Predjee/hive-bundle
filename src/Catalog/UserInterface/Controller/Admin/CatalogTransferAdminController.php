<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductListFilter;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogColumns;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormatInterface;
use Yiggle\Hive\Catalog\Application\Transfer\CatalogFormats;
use Yiggle\Hive\Catalog\Application\Transfer\ImportFilesInterface;
use Yiggle\Hive\Catalog\Application\Transfer\Message\StartImportMessage;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * Export of what the product list finds, and import: upload with a preview, then a trial or the import itself.
 *
 * @internal
 */
final class CatalogTransferAdminController extends AbstractController
{
    private const string PATH = '/admin/api/hive/catalog/';

    private const string CONTEXT = CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT;

    private const int MAX_BYTES = 20 * 1024 * 1024;

    public function __construct(
        private readonly CatalogFormats $formats,
        private readonly CatalogColumns $columns,
        private readonly ImportFilesInterface $files,
        private readonly CatalogAdminWriter $writer,
        private readonly CatalogJobReport $report,
        private readonly TransferServices $services,
    ) {
    }

    #[Route(self::PATH . 'export', name: 'hive_catalog_export', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function export(Request $request): StreamedResponse
    {
        $format = $this->format($request->query->getString('format', 'csv'));
        $locales = self::strings($request->query->all('locales')) ?: $this->services->locales->all();
        $columns = $this->columns->all($request->getLocale(), $locales);
        $wanted = self::strings($request->query->all('columns'));
        $columns = $wanted === [] ? $columns : array_intersect_key($columns, array_flip($wanted));
        $search = trim($request->query->getString('search'));
        $ids = $this->services->list->ids(ContentLocale::of($request), $search === '' ? null : $search, ProductListFilter::fromList($request->query->all('filter')));
        $response = new StreamedResponse(function () use ($format, $ids, $columns, $locales): void {
            $stream = fopen('php://output', 'w');
            \assert(\is_resource($stream));
            $this->services->export->write($format, $ids, $columns, $locales, $stream);
        });
        $response->headers->set('Content-Type', $format->mimeType() . '; charset=UTF-8');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, 'products-' . $this->services->clock->now()->format('Y-m-d') . '.' . $format::key()));

        return $response;
    }

    #[Route(self::PATH . 'imports', name: 'hive_catalog_imports_upload', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function upload(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > self::MAX_BYTES) {
            throw new BadRequestHttpException($this->services->trans('file_invalid', $request));
        }
        $format = $this->format(strtolower($file->getClientOriginalExtension()));
        $token = $this->files->keep($file->getPathname(), $format::key());
        try {
            $preview = $this->services->preview->of($format, (string) $this->files->path($token, $format::key()), $request->getLocale());
        } catch (\RuntimeException) {
            $this->files->remove($token, $format::key());
            throw new BadRequestHttpException($this->services->trans('file_unreadable', $request));
        }

        return new JsonResponse([
            'upload' => $token,
            'format' => $format::key(),
        ] + $preview, Response::HTTP_CREATED);
    }

    #[Route(self::PATH . 'imports/{upload}', name: 'hive_catalog_imports_start', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function start(string $upload, Request $request): JsonResponse
    {
        $payload = $request->toArray();
        $mapping = \is_array($payload['mapping'] ?? null) ? array_values(array_map(static fn (mixed $key): string => \is_string($key) ? $key : '', $payload['mapping'])) : [];
        $message = new StartImportMessage($upload, \is_string($payload['format'] ?? null) ? $payload['format'] : '', $mapping, (bool) ($payload['trial'] ?? true), ContentLocale::of($request));
        $job = $this->writer->write($message, CatalogJob::class, $request->getLocale());

        return new JsonResponse($this->report->of($job, $request->getLocale()), Response::HTTP_CREATED);
    }

    private function format(string $key): CatalogFormatInterface
    {
        try {
            return $this->formats->get($key);
        } catch (CatalogRuleViolation $unknown) {
            throw new NotFoundHttpException($unknown->getMessage());
        }
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return \is_array($values) ? array_values(array_filter($values, static fn (mixed $value): bool => \is_string($value) && $value !== '')) : [];
    }
}
