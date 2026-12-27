<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\RecoverableMessageHandlingException;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\EInvoiceDeliverer;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\SendEInvoice;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class SendEInvoiceHandler
{
    public function __construct(
        private EInvoiceDeliverer $deliverer,
    ) {
    }

    public function __invoke(SendEInvoice $message): void
    {
        if ($this->deliverer->deliver($message->invoiceId)) {
            throw new RecoverableMessageHandlingException('The e-invoice could not go out yet; it is tried again.');
        }
    }
}
