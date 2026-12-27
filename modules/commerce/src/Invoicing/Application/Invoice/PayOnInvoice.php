<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemes;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;

/**
 * Which orders are invoiced before the money comes in, and what their invoice asks the customer to pay.
 *
 * @internal
 */
final readonly class PayOnInvoice
{
    public function __construct(
        private FormInvoiceSettingsRepositoryInterface $invoiceSettings,
        private PaymentReferenceSchemes $references,
    ) {
    }

    /**
     * An order paid online waits for its payment, so a failed one never leaves an invoice behind.
     */
    public function invoicesOnPlacement(OrderInterface $order): bool
    {
        return $order->getState() === OrderState::Placed
            && $order->getPaymentMethod() === OrderPaymentMethod::Offline
            && $this->invoiceSettings->modeOf($order->getSubmission()->getForm()) === InvoiceMode::OnPlacement;
    }

    /**
     * @return PaymentRequest|null null once the money is in: the invoice then asks for nothing
     */
    public function requestFor(OrderInterface $order, ShopSettings $shop, string $invoiceNumber, \DateTimeImmutable $issuedAt): ?PaymentRequest
    {
        if ($order->getState() !== OrderState::Placed) {
            return null;
        }

        return new PaymentRequest(
            $shop->calendarDay($issuedAt),
            $this->invoiceSettings->paymentTermOf($order->getSubmission()->getForm()) ?? $shop->payment()->paymentTermDays(),
            $this->references->get($shop->payment()->paymentReferenceScheme())->reference($invoiceNumber),
        );
    }
}
