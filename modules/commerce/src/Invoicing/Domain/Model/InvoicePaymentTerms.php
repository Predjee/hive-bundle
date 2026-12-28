<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * What the invoice asks to be paid and by when, and how far the seller has gone in asking for it. Whether there is
 * still money open is the order's; the invoice asks these terms only when there is.
 *
 * @internal
 */
#[ORM\Embeddable]
final class InvoicePaymentTerms
{
    /**
     * Overdue itself is derived; only the moment it was first told is kept, so it is told once.
     */
    #[ORM\Column(name: 'overdue_noticed_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $overdueNoticedAt = null;

    #[ORM\Column(name: 'reminders_sent', type: 'smallint', options: [
        'default' => 0,
    ])]
    private int $remindersSent = 0;

    private function __construct(
        // Empty on invoices issued before 0.8, whose date is the day they were issued.
        #[ORM\Column(name: 'issue_date', type: 'date_immutable', nullable: true)]
        private ?\DateTimeImmutable $issueDate,
        #[ORM\Column(name: 'amount_due_cents', type: 'bigint', options: [
            'default' => 0,
        ])]
        private int $amountDueMinor = 0,
        #[ORM\Column(name: 'due_date', type: 'date_immutable', nullable: true)]
        private ?\DateTimeImmutable $dueDate = null,
        #[ORM\Column(name: 'payment_term_days', type: 'integer', nullable: true)]
        private ?int $paymentTermDays = null,
        #[ORM\Column(name: 'payment_reference', type: 'string', length: PaymentRequest::MAX_REFERENCE_LENGTH, nullable: true)]
        private ?string $paymentReference = null,
    ) {
    }

    /**
     * Without a request the money is in, or a credit note asks for nothing.
     */
    public static function on(\DateTimeImmutable $issueDate, int $amountMinor, ?PaymentRequest $request = null): self
    {
        return $request === null
            ? new self($issueDate)
            : new self($issueDate, $amountMinor, $request->dueDate, $request->termDays, $request->reference);
    }

    /**
     * What was asked stays asked: a corrected invoice gives no new term, and the customer may have written down the reference.
     */
    public function reissuedOn(\DateTimeImmutable $issueDate): self
    {
        $terms = clone $this;
        $terms->issueDate = $issueDate;

        return $terms;
    }

    public function issueDate(): ?\DateTimeImmutable
    {
        return $this->issueDate;
    }

    public function amountDueMinor(): int
    {
        return $this->amountDueMinor;
    }

    public function dueDate(): ?\DateTimeImmutable
    {
        return $this->dueDate;
    }

    public function paymentTermDays(): ?int
    {
        return $this->paymentTermDays;
    }

    public function paymentReference(): ?string
    {
        return $this->paymentReference;
    }

    public function remindersSent(): int
    {
        return $this->remindersSent;
    }

    /**
     * Compared as days, because a stored date carries the server's zone and the seller's day the shop's.
     */
    public function isPastDueOn(\DateTimeImmutable $sellerDay): bool
    {
        return $this->amountDueMinor > 0
            && $this->dueDate !== null
            && $this->dueDate->format('Y-m-d') < $sellerDay->format('Y-m-d');
    }

    /**
     * Null once it was noticed before: the invoice is told overdue once.
     */
    public function withOverdueNoticed(\DateTimeImmutable $now): ?self
    {
        if ($this->overdueNoticedAt !== null) {
            return null;
        }
        $terms = clone $this;
        $terms->overdueNoticedAt = $now;

        return $terms;
    }

    /**
     * The terms with the reminder that is due counted, or null when none is due. Counted before the mail goes out, so
     * a repeated run never reminds twice.
     */
    public function withReminderDue(\DateTimeImmutable $sellerDay, ReminderSchedule $schedule): ?self
    {
        if (! $this->isPastDueOn($sellerDay) || ! $this->dueDate instanceof \DateTimeImmutable) {
            return null;
        }
        $daysOverdue = (int) new \DateTimeImmutable($this->dueDate->format('Y-m-d'))
            ->diff(new \DateTimeImmutable($sellerDay->format('Y-m-d')))
            ->days;
        $reminder = $schedule->dueReminder($daysOverdue, $this->remindersSent);
        if ($reminder === null) {
            return null;
        }
        $terms = clone $this;
        $terms->remindersSent = $reminder;

        return $terms;
    }
}
