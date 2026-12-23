<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Mail;

use Yiggle\Hive\Form\Application\Locale\FormLocale;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceDocument;
use Yiggle\Hive\Invoicing\Application\Invoice\InvoiceLinkGeneratorInterface;
use Yiggle\Hive\Invoicing\Application\Layout\View\InvoicePaymentView;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Composition\StatusMailOccasion;
use Yiggle\Hive\Notification\Application\Mail\Port\MailContextProviderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The other status mails go out before payment, so they have neither. Payment instructions are only offered on forms
 * that invoice an order when it is placed, and only while the order is still open.
 *
 * @internal
 */
final readonly class InvoiceMailContextProvider implements MailContextProviderInterface
{
    private const string AMOUNT_DUE = 'amount_due';

    private const string DUE_DATE = 'due_date';

    private const string PAYMENT_REFERENCE = 'payment_reference';

    private const string BANK_ACCOUNT = 'bank_account';

    private const string AMOUNT_OPEN = 'amount_open';

    private const string REMINDER_NUMBER = 'reminder_number';

    private const string INVOICE_NUMBER = 'invoice_number';

    private const array DUTCH_ALIASES = [
        'te_betalen' => self::AMOUNT_DUE,
        'vervaldatum' => self::DUE_DATE,
        'betalingskenmerk' => self::PAYMENT_REFERENCE,
        'rekeningnummer' => self::BANK_ACCOUNT,
        'openstaand_bedrag' => self::AMOUNT_OPEN,
        'herinnering' => self::REMINDER_NUMBER,
        'factuurnummer' => self::INVOICE_NUMBER,
    ];

    public function __construct(
        private OrderRepositoryInterface $orders,
        private InvoiceRepositoryInterface $invoices,
        private InvoiceLinkGeneratorInterface $links,
        private FormInvoiceSettingsRepositoryInterface $invoiceSettings,
        private InvoiceDocument $document,
        private FormLocale $locale,
        private MoneyFormatter $money,
    ) {
    }

    #[\Override]
    public function context(FormInterface $form, SubmissionInterface $submission, ?StatusMailOccasion $statusMail): array
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null) {
            return [
                'invoiceUrl' => null,
                'creditNoteUrl' => null,
                'paymentInstructions' => null,
                'paymentOverdue' => false,
            ];
        }
        // A reminder asks for the same money as the confirmation; other status mails only follow a credit note.
        $reminder = $statusMail?->type === InvoiceMailType::InvoiceReminder;
        $asksForMoney = $statusMail === null || $reminder;
        $invoice = $asksForMoney ? $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY) : null;
        $creditNote = $asksForMoney ? null : $this->latestCreditNote($order);

        return [
            'invoiceUrl' => $invoice?->getType() === InvoiceType::Invoice ? $this->links->generate($invoice) : null,
            'creditNoteUrl' => $creditNote === null ? null : $this->links->generate($creditNote),
            'paymentInstructions' => $invoice === null ? null : $this->instructions($form, $order, $invoice, $reminder),
            // Its terms name a due date that has passed by the time a reminder goes out.
            'paymentOverdue' => $reminder,
        ];
    }

    #[\Override]
    public function variableNames(FormInterface $form): array
    {
        return $this->invoiceSettings->modeOf($form) === InvoiceMode::OnPlacement
            ? [self::INVOICE_NUMBER, self::AMOUNT_DUE, self::AMOUNT_OPEN, self::DUE_DATE, self::PAYMENT_REFERENCE, self::BANK_ACCOUNT, self::REMINDER_NUMBER]
            : [];
    }

    #[\Override]
    public function variables(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt): array
    {
        $order = $this->orders->findBySubmission($submission);
        $invoice = $order === null ? null : $this->invoices->findByIssueKey($order, Invoice::INVOICE_KEY);
        $instructions = $order === null || $invoice === null ? null : $this->instructions($form, $order, $invoice, false);
        $variables = [
            self::AMOUNT_DUE => $instructions->amountDue ?? '',
            self::DUE_DATE => $instructions->dueDate ?? '',
            self::PAYMENT_REFERENCE => $instructions->reference ?? '',
            self::BANK_ACCOUNT => $instructions->bankAccount ?? '',
            self::AMOUNT_OPEN => $order === null || $instructions === null ? '' : $this->openAmount($form, $order),
            self::INVOICE_NUMBER => $instructions === null ? '' : (string) $invoice?->getNumber(),
            self::REMINDER_NUMBER => self::reminderNumber($invoice),
        ];
        foreach (self::DUTCH_ALIASES as $alias => $name) {
            $variables[$alias] = $variables[$name];
        }

        return $variables;
    }

    private static function reminderNumber(?InvoiceInterface $invoice): string
    {
        $sent = $invoice === null ? 0 : Invoice::of($invoice)->getRemindersSent();

        return $sent === 0 ? '' : (string) $sent;
    }

    private function latestCreditNote(OrderInterface $order): ?InvoiceInterface
    {
        $creditNotes = array_filter($this->invoices->forOrder($order), static fn (InvoiceInterface $document): bool => $document->getType() === InvoiceType::CreditNote);

        return $creditNotes === [] ? null : end($creditNotes);
    }

    private function openAmount(FormInterface $form, OrderInterface $order): string
    {
        $open = $order->getOpenAmount();

        return $this->money->format(max(0, $open->minor), $open->currency, $this->locale->of($form));
    }

    private function instructions(FormInterface $form, OrderInterface $order, InvoiceInterface $invoice, bool $stillOpen): ?InvoicePaymentView
    {
        if ($order->getState() !== OrderState::Placed || $invoice->getType() !== InvoiceType::Invoice) {
            return null;
        }
        $payment = $this->document->payment($invoice, $this->locale->of($form));

        return $stillOpen ? $payment?->withAmountDue($this->openAmount($form, $order)) : $payment;
    }
}
