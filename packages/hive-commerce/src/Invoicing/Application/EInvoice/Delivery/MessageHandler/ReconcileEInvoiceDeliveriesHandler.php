<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\EInvoiceStatusUpdates;
use Yiggle\Hive\Invoicing\Application\EInvoice\Delivery\Message\ReconcileEInvoiceDeliveries;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class ReconcileEInvoiceDeliveriesHandler
{
    public function __construct(
        private EInvoiceStatusUpdates $updates,
    ) {
    }

    public function __invoke(ReconcileEInvoiceDeliveries $message): void
    {
        $this->updates->reconcile();
    }
}
