<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * Owned by the invoicing context, so neither the form nor its payment settings know invoices.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_form_invoice_settings')]
final class FormInvoiceSettings
{
    public function __construct(
        #[ORM\Id]
        #[ORM\OneToOne(targetEntity: Form::class)]
        #[ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')]
        private Form $form,
        #[ORM\Column(name: 'invoice_mode', length: 20, enumType: InvoiceMode::class)]
        private InvoiceMode $mode = InvoiceMode::Off,
        // Empty for the shop's payment term.
        #[ORM\Column(name: 'payment_term_days', type: 'integer', nullable: true)]
        private ?int $paymentTermDays = null,
        /**
         * @var list<int>|null
         */
        #[ORM\Column(name: 'reminder_days', type: 'json', nullable: true)]
        private ?array $reminderDays = null,
    ) {
        self::assertTerm($paymentTermDays);
        new ReminderSchedule($reminderDays ?? []);
    }

    public function getForm(): FormInterface
    {
        return $this->form;
    }

    public function getMode(): InvoiceMode
    {
        return $this->mode;
    }

    public function changeMode(InvoiceMode $mode): void
    {
        $this->mode = $mode;
    }

    public function getPaymentTermDays(): ?int
    {
        return $this->paymentTermDays;
    }

    public function changePaymentTerm(?int $days): void
    {
        self::assertTerm($days);
        $this->paymentTermDays = $days;
    }

    public function getReminders(): ReminderSchedule
    {
        return new ReminderSchedule($this->reminderDays ?? []);
    }

    public function changeReminders(ReminderSchedule $reminders): void
    {
        $this->reminderDays = $reminders->isEmpty() ? null : $reminders->days;
    }

    private static function assertTerm(?int $days): void
    {
        if ($days !== null && ($days < 0 || $days > PaymentRequest::MAX_TERM_DAYS)) {
            throw new \InvalidArgumentException('A payment term is 0 to 365 days.');
        }
    }
}
