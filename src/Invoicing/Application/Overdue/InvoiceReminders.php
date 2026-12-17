<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Overdue;

use Symfony\Component\Messenger\MessageBusInterface;
use Yiggle\Hive\Invoicing\Domain\Mail\InvoiceMailType;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Message\SendStatusMail;
use Yiggle\Hive\Ordering\Application\Shop\SellerCalendar;

/**
 * The reminder is counted on the invoice before its mail is queued, and the mail log sends each number once, so a
 * missed or repeated run never reminds twice.
 *
 * @internal
 */
final readonly class InvoiceReminders
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private FormInvoiceSettingsRepositoryInterface $settings,
        private SellerCalendar $calendar,
        private MessageBusInterface $bus,
    ) {
    }

    /**
     * @return int the reminders queued
     */
    public function send(): int
    {
        $today = $this->calendar->today();
        /** @var array<string, ReminderSchedule> $schedules */
        $schedules = [];
        $queued = 0;
        foreach ($this->invoices->overdueOn($today) as $invoice) {
            $submission = $invoice->getOrder()?->getSubmission();
            if ($submission === null) {
                continue;
            }
            $form = $submission->getForm();
            $schedule = $schedules[$form->getUuid()] ??= $this->settings->remindersOf($form);
            $reminder = Invoice::of($invoice)->remind($today, $schedule);
            if ($reminder === null) {
                continue;
            }
            $this->invoices->save($invoice);
            $this->bus->dispatch(new SendStatusMail($submission->getUuid(), InvoiceMailType::InvoiceReminder->value, (string) $reminder));
            ++$queued;
        }

        return $queued;
    }
}
