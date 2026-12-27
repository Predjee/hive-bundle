<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutEditorData;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutPreview;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutVersions;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoicePreviewSource;
use Yiggle\Hive\Invoicing\Application\Admin\Layout\NoInvoiceToPreview;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoicePreviewAccess;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoiceResponse;
use Yiggle\Hive\Invoicing\UserInterface\Http\NoInvoiceToPreviewResponse;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ContentLocale;

/**
 * Read-only: a saved version is history that issued invoices point to.
 *
 * @internal
 */
#[RequiresPermission(OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, PermissionTypes::VIEW)]
final class InvoiceLayoutVersionsAdminController extends AbstractController
{
    public function __construct(
        private readonly InvoiceLayoutVersions $versions,
        private readonly InvoiceLayoutPreview $preview,
        private readonly InvoiceLayoutEditorData $editorData,
        private readonly TranslatorInterface $translator,
        private readonly SecurityCheckerInterface $securityChecker,
    ) {
    }

    #[Route('/admin/api/hive/invoice-layout/versions', name: 'hive_invoice_layout_versions', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse([
            'versions' => $this->versions->list(),
        ]);
    }

    #[Route('/admin/api/hive/invoice-layout/versions/{id}', name: 'hive_invoice_layout_version', methods: ['GET'])]
    public function detail(string $id): JsonResponse
    {
        return new JsonResponse($this->editorData->layout($this->version($id)));
    }

    #[Route('/admin/api/hive/invoice-layout/versions/{id}/preview', name: 'hive_invoice_layout_version_preview', methods: ['GET'])]
    public function preview(string $id, Request $request): Response
    {
        $version = $this->version($id);
        $locale = ContentLocale::of($request);
        $source = InvoicePreviewSource::tryFrom($request->query->getString('source')) ?? InvoicePreviewSource::Sample;
        InvoicePreviewAccess::check($this->securityChecker, $source);
        try {
            return InvoiceResponse::inline($this->preview->renderVersion($version, $source, $locale));
        } catch (NoInvoiceToPreview) {
            return NoInvoiceToPreviewResponse::in($this->translator, $request->getLocale());
        }
    }

    private function version(string $id): InvoiceLayoutVersion
    {
        return $this->versions->find($id) ?? throw $this->createNotFoundException();
    }
}
