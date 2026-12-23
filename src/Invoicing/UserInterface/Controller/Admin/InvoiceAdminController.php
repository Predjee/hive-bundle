<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Component\Security\SecuredControllerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\EInvoice\EInvoiceFiles;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceRendererInterface;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceGap;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\EInvoiceDeliveryRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Invoicing\UserInterface\Http\InvoiceResponse;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * For editors who may view the submissions of its form. The download serves the inbox; the summary and the inline
 * document serve the *Invoices* list and also need its permission. An issued invoice is never changed here.
 *
 * @internal
 */
#[AsController]
final readonly class InvoiceAdminController implements SecuredControllerInterface
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private InvoiceRendererInterface $renderer,
        private FormAccessInterface $formAccess,
        private SecurityCheckerInterface $securityChecker,
        private EInvoiceFiles $eInvoices,
        private EInvoiceDeliveryRepositoryInterface $deliveries,
    ) {
    }

    #[Route('/admin/api/hive/invoices/{id}', name: 'hive_invoice_download', methods: ['GET'])]
    public function download(string $id, Request $request): Response
    {
        $this->requireList();

        return InvoiceResponse::attachment($this->renderer->render($this->invoice($id), $request->getLocale()));
    }

    #[Route('/admin/api/hive/invoices/{id}/document', name: 'hive_invoice_document', methods: ['GET'])]
    public function document(string $id, Request $request): Response
    {
        $this->requireList();

        return InvoiceResponse::framedBySelf($this->renderer->render($this->invoice($id), $request->getLocale()));
    }

    #[Route('/admin/api/hive/invoices/{id}/e-invoice', name: 'hive_invoice_e_invoice', methods: ['GET'])]
    public function eInvoice(string $id, Request $request): Response
    {
        $this->requireList();

        return InvoiceResponse::attachment($this->eInvoices->ubl($this->invoice($id), $request->getLocale()) ?? throw new NotFoundHttpException());
    }

    /**
     * What the view's toolbar needs: the number for its title, where the submission is, and why there is no
     * e-invoice when there is none.
     */
    #[Route('/admin/api/hive/invoices/{id}/summary', name: 'hive_invoice_summary', methods: ['GET'])]
    public function summary(string $id, Request $request): JsonResponse
    {
        $this->requireList();
        $invoice = $this->invoice($id);
        $submission = $invoice->getOrder()?->getSubmission();

        return new JsonResponse([
            'id' => $invoice->getId(),
            'number' => $invoice->getNumber(),
            'kind' => $invoice->getType()->value,
            'formId' => $submission?->getForm()->getUuid(),
            'submissionId' => $submission?->getUuid(),
            'eInvoiceGaps' => array_map(static fn (EInvoiceGap $gap): string => $gap->value, $this->eInvoices->gaps($invoice, $request->getLocale())),
            'eInvoiceDelivery' => $this->delivery($invoice),
        ]);
    }

    #[\Override]
    public function getSecurityContext(): string
    {
        return SubmissionAdminKeys::SECURITY_CONTEXT;
    }

    #[\Override]
    public function getLocale(Request $request): ?string
    {
        return null;
    }

    private function invoice(string $id): InvoiceInterface
    {
        $invoice = $this->invoices->find($id) ?? throw new NotFoundHttpException();
        $form = $invoice->getOrder()?->getSubmission()->getForm() ?? throw new NotFoundHttpException();
        $this->formAccess->isGranted($form->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW) || throw new AccessDeniedHttpException();

        return $invoice;
    }

    /**
     * @return array{status: string, recipient: ?string, error: ?string}|null
     */
    private function delivery(InvoiceInterface $invoice): ?array
    {
        $delivery = $this->deliveries->forInvoice($invoice->getId());

        return $delivery === null ? null : [
            'status' => $delivery->status()->value,
            'recipient' => $delivery->recipient(),
            'error' => $delivery->lastError(),
        ];
    }

    private function requireList(): void
    {
        $this->securityChecker->checkPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW);
    }
}
