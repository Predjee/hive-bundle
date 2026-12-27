<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\UserInterface\Controller\Admin\Transfer;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Transfer\ImportFilesInterface;
use Yiggle\Hive\Catalog\Application\Transfer\ImportPreview;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * @internal Keeps an uploaded file and shows what it holds before anything is imported.
 */
#[AsController]
final readonly class UploadCatalogImportAdminController
{
    private const int MAX_BYTES = 20 * 1024 * 1024;

    public function __construct(
        private TransferFormats $formats,
        private ImportFilesInterface $files,
        private ImportPreview $preview,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(TransferFormats::PATH . 'imports', name: 'hive_catalog_imports_upload', methods: ['POST'])]
    #[RequiresPermission(CatalogAdminKeys::PRODUCTS_SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function __invoke(Request $request): JsonResponse
    {
        $file = $request->files->get('file');
        if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > self::MAX_BYTES) {
            throw new BadRequestHttpException($this->translator->trans('yiggle_hive.catalog.transfer.error.file_invalid', [], 'admin', $request->getLocale()));
        }
        $format = $this->formats->get(strtolower($file->getClientOriginalExtension()));
        $token = $this->files->keep($file->getPathname(), $format::key());
        try {
            $preview = $this->preview->of($format, (string) $this->files->path($token, $format::key()), $request->getLocale());
        } catch (\RuntimeException) {
            $this->files->remove($token, $format::key());
            throw new BadRequestHttpException($this->translator->trans('yiggle_hive.catalog.transfer.error.file_unreadable', [], 'admin', $request->getLocale()));
        }

        return new JsonResponse([
            'upload' => $token,
            'format' => $format::key(),
        ] + $preview, Response::HTTP_CREATED);
    }
}
