<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;

/**
 * Whether marking an order paid sends an invoice. It reaches the customer as a link in the confirmation, so on
 * request that goes out again.
 *
 * @internal
 */
final readonly class InvoiceOnPayment
{
    public function __construct(
        #[Autowire(param: 'yiggle_hive.commerce.invoices.enabled')]
        private bool $invoicesEnabled = false,
        private ?OrderDocumentsInterface $documents = null,
    ) {
    }

    public function sends(OrderInterface $order): bool
    {
        return $this->invoicesEnabled && $this->documents?->invoicesOnPayment($order->getSubmission()->getForm()) === true;
    }
}
