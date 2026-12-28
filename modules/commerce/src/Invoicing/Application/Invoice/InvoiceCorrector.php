<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceAddressee;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceNotCorrected;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderStoreInterface;

/**
 * An issued invoice never changes. With the wrong name on it, it is credited and the order gets a new one; no money moves.
 *
 * @internal
 */
final readonly class InvoiceCorrector
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private OrderStoreInterface $orders,
        private InvoiceIssuer $issuer,
        private InvoiceNumbering $numbering,
        private EventDispatcherInterface $events,
        private CorrectableInvoice $correctable,
    ) {
    }

    /**
     * @throws InvoiceNotCorrected
     */
    public function correct(OrderInterface $order, InvoiceAddressee $addressee): InvoiceInterface
    {
        $corrected = $this->orders->exclusively(Order::of($order), fn (Order $locked): InvoiceInterface => $this->replace($locked, $addressee));
        $this->events->dispatch(new InvoiceIssuedEvent($corrected));

        return $corrected;
    }

    private function replace(Order $order, InvoiceAddressee $addressee): InvoiceInterface
    {
        $wrong = Invoice::of($this->correctable->of($order) ?? throw InvoiceNotCorrected::none());
        if ($wrong->isReverseCharged() && $addressee->fields['taxId'] === null) {
            throw InvoiceNotCorrected::needsTaxId();
        }
        $shop = $this->numbering->completeShop() ?? throw InvoiceNotCorrected::businessDetails();
        $this->issuer->creditNote($order, 'correction-' . $wrong->getNumber());
        $wrong->makeWay();
        $this->invoices->save($wrong);

        return $this->numbering->numbered($shop, static fn (InvoiceLayoutVersion $layout, string $number, \DateTimeImmutable $at): InvoiceInterface => $wrong->correctedTo($addressee, $shop, $layout, $number, $at));
    }
}
