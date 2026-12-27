<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;

/**
 * The order is already stored, so a failure here is logged and never undoes it; the order stays owed its invoice.
 *
 * @internal
 */
final readonly class IssueInvoiceOnPlacement
{
    public function __construct(
        private InvoiceIssuer $issuer,
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener]
    public function __invoke(OrderPlacedEvent $event): void
    {
        try {
            $this->issuer->invoiceOnPlacement($event->order);
        } catch (\Throwable $exception) {
            $this->logger->critical('The invoice of order {order} could not be issued.', [
                'order' => $event->order->getId(),
                'exception' => $exception,
            ]);
        }
    }
}
