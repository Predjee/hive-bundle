<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Admin\Message\CorrectInvoiceMessage;
use Yiggle\Hive\Invoicing\Application\Invoice\CorrectableInvoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceAddressee;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\ConfirmationResenderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Another name or address on an invoice that is out already.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
#[RequiresPermission(InvoicingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class InvoiceCorrectionAdminController
{
    private const string PATH = '/admin/api/hive/submissions/{uuid}/invoice-correction';

    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private CorrectableInvoice $correctable,
        private ConfirmationResenderInterface $resender,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH, name: 'hive_invoice_correction', methods: ['GET'])]
    public function show(string $uuid): JsonResponse
    {
        $order = $this->orders->findBySubmission($this->submissions->get($uuid, PermissionTypes::EDIT));
        $invoice = ($order === null ? null : $this->correctable->of($order)) ?? throw new NotFoundHttpException();

        return new JsonResponse([
            'number' => $invoice->getNumber(),
            'fields' => InvoiceAddressee::of($invoice->getCustomer())->fields,
        ]);
    }

    #[Route(self::PATH, name: 'hive_invoice_correct', methods: ['POST'])]
    public function correct(string $uuid, Request $request): JsonResponse
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $invoice = $this->commands->write(new CorrectInvoiceMessage($uuid, $data->all()), InvoiceInterface::class);
        $sent = $data->getBoolean('tell') && $this->resender->resend($submission)->isSent();

        return new JsonResponse([
            'message' => $this->translator->trans($sent ? 'yiggle_hive.commerce.invoice_correction.done_and_sent' : 'yiggle_hive.commerce.invoice_correction.done', [
                '%number%' => $invoice->getNumber(),
            ], 'admin', $request->getLocale()),
        ]);
    }
}
