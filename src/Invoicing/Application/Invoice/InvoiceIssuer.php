<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Event\CreditNoteIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Event\InvoiceIssuedEvent;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;

/**
 * Each once: asking again returns the document already issued, so a repeated webhook issues nothing new. An order paid
 * on a form that sends invoices is first marked as owed one, so an invoice that cannot be issued yet is issued later.
 *
 * @internal
 */
final readonly class InvoiceIssuer
{
    /**
     * Issue key of the credit note that corrects the invoice of an order cancelled before it was paid.
     */
    public const string CANCELLATION_KEY = 'cancellation';

    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private FormInvoiceSettingsRepositoryInterface $invoiceSettings,
        private ShopSettingsRepositoryInterface $shopSettings,
        private OrdersOwedAnInvoiceInterface $owed,
        private CurrentInvoiceLayout $layout,
        private EventDispatcherInterface $events,
        private PayOnInvoice $payOnInvoice,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * The form sends one and the business details are complete.
     */
    public function invoicesOnPayment(FormInterface $form): bool
    {
        return $this->invoiceSettings->modeOf($form) === InvoiceMode::OnPayment
            && $this->completeShop() !== null;
    }

    /**
     * @return InvoiceInterface|null null when the order is not paid, its form sends no invoice or the business details are
     *                      incomplete
     */
    public function invoice(OrderInterface $order): ?InvoiceInterface
    {
        if ($order->getState() !== OrderState::Paid) {
            return null;
        }
        if (! $this->invoiceSettings->modeOf($order->getSubmission()->getForm())->sendsInvoices()) {
            return null;
        }
        $entity = Order::of($order);
        if ($entity->oweInvoice()) {
            $this->owed->save($entity);
        }

        return $this->issue($entity);
    }

    /**
     * The invoice asks the customer to pay within the payment term.
     *
     * @return InvoiceInterface|null null when the order is not invoiced before payment or business details are
     *                               incomplete
     */
    public function invoiceOnPlacement(OrderInterface $order): ?InvoiceInterface
    {
        if (! $this->payOnInvoice->invoicesOnPlacement($order)) {
            return null;
        }
        $entity = Order::of($order);
        if ($entity->oweInvoice()) {
            $this->owed->save($entity);
        }

        return $this->issue($entity);
    }

    /**
     * Dated today, whatever its form sends now.
     *
     * @return InvoiceInterface|null null when the order is owed no invoice, its money was charged back or the business
     *                      details are incomplete
     */
    public function missedInvoice(Order $order): ?InvoiceInterface
    {
        if (! $order->owesInvoice() || ($order->getState() !== OrderState::Placed && ! $order->getState()->hasBeenPaid())) {
            return null;
        }

        return $this->issue($order);
    }

    /**
     * Only the refund's lines when the refund sent back part of the order.
     *
     * @return InvoiceInterface|null null when the order has no invoice to credit or the business details are incomplete
     */
    public function creditNote(OrderInterface $order, string $refundKey, ?RefundInterface $refund = null): ?InvoiceInterface
    {
        if ($refundKey === Invoice::INVOICE_KEY) {
            throw new \InvalidArgumentException('A refund key cannot be the invoice key.');
        }
        $invoice = $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY);
        if ($invoice === null) {
            return null;
        }
        $existing = $this->invoices->findByIssueKey($order, $refundKey);
        if ($existing !== null) {
            return $existing;
        }
        $shop = $this->completeShop();
        if ($shop === null) {
            return null;
        }

        $whole = $refund === null || $refund->getAmountMinor() === $order->getTotal()->minor;
        $creditNote = $this->numbered($shop, static fn (InvoiceLayoutVersion $layout, string $number, \DateTimeImmutable $at): InvoiceInterface => $whole
            ? Invoice::creditNoteFor(Invoice::of($invoice), $shop, $layout, $number, $refundKey, $at)
            : Invoice::creditNoteForRefund(Invoice::of($invoice), Refund::of($refund), $shop, $layout, $number, $refundKey, $at));
        $this->events->dispatch(new CreditNoteIssuedEvent($creditNote));

        return $creditNote;
    }

    private function issue(Order $order): ?InvoiceInterface
    {
        $shop = $this->completeShop();
        if ($shop === null) {
            return null;
        }
        $existing = $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY);
        if ($existing !== null) {
            return $existing;
        }

        $invoice = $this->numbered($shop, fn (InvoiceLayoutVersion $layout, string $number, \DateTimeImmutable $at): InvoiceInterface => Invoice::forOrder(
            $order,
            $shop,
            $layout,
            $number,
            $at,
            $this->payOnInvoice->requestFor($order, $shop, $number, $at),
        ));
        $this->events->dispatch(new InvoiceIssuedEvent($invoice));

        return $invoice;
    }

    private function completeShop(): ?ShopSettings
    {
        $shop = $this->shopSettings->find();

        return $shop !== null && ShopSettingsSummaries::missingDetails($shop) === [] ? $shop : null;
    }

    /**
     * So no two documents ever carry the same number. The layout version is taken under the same lock, so two documents
     * issued at once never both add one.
     *
     * @param \Closure(InvoiceLayoutVersion, string, \DateTimeImmutable): InvoiceInterface $create
     */
    private function numbered(ShopSettings $shop, \Closure $create): InvoiceInterface
    {
        $at = $this->clock->now();
        $format = $shop->invoicing()->numberFormat();
        $year = $format->withYear ? (int) $at->format('Y') : 0;

        return $this->invoices->issueNumbered(Invoice::SERIES, $year, fn (int $sequence): InvoiceInterface => $create($this->layout->version(), $format->format($sequence, $at), $at));
    }
}
