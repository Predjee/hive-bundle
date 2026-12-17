<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\PaymentRequest;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Ordering\Application\PaymentReference\PaymentReferenceSchemes;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;

/**
 * Which orders are invoiced before the money comes in, and what their invoice asks the customer to pay.
 *
 * @internal
 */
final readonly class PayOnInvoice
{
    public function __construct(
        private FormInvoiceSettingsRepositoryInterface $invoiceSettings,
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private PaymentReferenceSchemes $references,
    ) {
    }

    /**
     * An order paid online waits for its payment, so a failed one never leaves an invoice behind.
     */
    public function invoicesOnPlacement(OrderInterface $order): bool
    {
        $form = $order->getSubmission()->getForm();

        return $order->getState() === OrderState::Placed
            && $this->invoiceSettings->modeOf($form) === InvoiceMode::OnPlacement
            && $this->paymentSettings->settingsFor($form)->getPaymentMode() === PaymentMode::Offline;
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
            $this->invoiceSettings->paymentTermOf($order->getSubmission()->getForm()) ?? $shop->getPaymentTermDays(),
            $this->references->get($shop->getPaymentReferenceScheme())->reference($invoiceNumber),
        );
    }
}
