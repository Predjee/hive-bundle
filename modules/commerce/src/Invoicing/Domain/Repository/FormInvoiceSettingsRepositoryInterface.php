<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;

/**
 * The answer to "Send an invoice?" per form; a form without one sends none.
 *
 * @internal
 */
interface FormInvoiceSettingsRepositoryInterface
{
    public function modeOf(FormInterface $form): InvoiceMode;

    /**
     * Null for the shop's payment term.
     */
    public function paymentTermOf(FormInterface $form): ?int;

    public function save(FormInterface $form, InvoiceMode $mode, ?int $paymentTermDays): void;

    public function remindersOf(FormInterface $form): ReminderSchedule;

    public function saveReminders(FormInterface $form, ReminderSchedule $reminders): void;

    public function anySendsInvoices(): bool;

    /**
     * Whether any form asks to be paid by its invoice, which only the scheduler follows up.
     */
    public function anyInvoicesOnPlacement(): bool;
}
