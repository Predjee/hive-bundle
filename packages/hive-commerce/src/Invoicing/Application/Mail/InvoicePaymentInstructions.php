<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoicePaymentView;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;

/**
 * How to pay an invoice that is still open, in the form's language.
 *
 * @internal
 */
final readonly class InvoicePaymentInstructions
{
    public function __construct(
        private InvoiceDocument $document,
        private FormLocaleInterface $locale,
        private MoneyFormatter $money,
    ) {
    }

    /**
     * Null for an order no longer waiting for its money, or for a credit note.
     *
     * @param bool $stillOpen asks for what is left rather than the invoice total
     */
    public function of(FormInterface $form, OrderInterface $order, InvoiceInterface $invoice, bool $stillOpen): ?InvoicePaymentView
    {
        if ($order->getState() !== OrderState::Placed || $invoice->getType() !== InvoiceType::Invoice) {
            return null;
        }
        $payment = $this->document->payment($invoice, $this->locale->of($form));

        return $stillOpen ? $payment?->withAmountDue($this->openAmount($form, $order)) : $payment;
    }

    public function openAmount(FormInterface $form, OrderInterface $order): string
    {
        $open = $order->getOpenAmount();

        return $this->money->format(max(0, $open->minor), $open->currency, $this->locale->of($form));
    }
}
