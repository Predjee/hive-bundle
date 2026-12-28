<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Invoicing\Application\Admin\Message\CorrectInvoiceMessage;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceCorrector;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceAddressee;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceNotCorrected;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivity;
use Yiggle\Hive\Ordering\Application\Admin\OrderingActivityLogInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler(bus: 'sulu_message_bus')]
final readonly class CorrectInvoiceMessageHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private InvoiceCorrector $corrector,
        private OrderingActivityLogInterface $activity,
    ) {
    }

    /**
     * @throws InvoiceNotCorrected
     */
    public function __invoke(CorrectInvoiceMessage $message): InvoiceInterface
    {
        $submission = $this->submissions->findByUuid($message->submissionUuid);
        $order = $submission === null ? null : $this->orders->findBySubmission($submission);
        if ($order === null) {
            throw InvoiceNotCorrected::none();
        }
        $invoice = $this->corrector->correct($order, InvoiceAddressee::entered($message->addressee));
        $this->activity->record(OrderingActivity::invoiceCorrected($order, $invoice->getNumber()));

        return $invoice;
    }
}
