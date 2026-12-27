<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * The real invoice a layout preview may show: the latest one of a form whose submissions the editor may view, since
 * the shop settings permission alone does not let anyone read a buyer's details.
 *
 * @internal
 */
final readonly class PreviewableInvoice
{
    private const string VIEW = 'view';

    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private FormAccessInterface $formAccess,
    ) {
    }

    public function latest(): ?InvoiceInterface
    {
        $invoice = $this->invoices->latest($this->formAccess->deniedFormUuids(SubmissionAdminKeys::SECURITY_CONTEXT, self::VIEW));
        $form = $invoice?->getOrder()?->getSubmission()->getForm();

        return $form !== null && $this->formAccess->isGranted($form->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, self::VIEW) ? $invoice : null;
    }
}
