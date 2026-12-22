<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\ReminderSchedule;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;

final class InMemoryFormInvoiceSettings implements FormInvoiceSettingsRepositoryInterface
{
    /**
     * @var \WeakMap<FormInterface, array{InvoiceMode, ?int}>
     */
    private \WeakMap $settings;

    /**
     * @var \WeakMap<FormInterface, ReminderSchedule>
     */
    private \WeakMap $reminders;

    public function __construct()
    {
        $this->settings = new \WeakMap();
        $this->reminders = new \WeakMap();
    }

    public static function with(FormInterface $form, InvoiceMode $mode, ?int $paymentTermDays = null): self
    {
        $repository = new self();
        $repository->save($form, $mode, $paymentTermDays);

        return $repository;
    }

    #[\Override]
    public function modeOf(FormInterface $form): InvoiceMode
    {
        return ($this->settings[$form] ?? null)[0] ?? InvoiceMode::Off;
    }

    #[\Override]
    public function paymentTermOf(FormInterface $form): ?int
    {
        return ($this->settings[$form] ?? null)[1] ?? null;
    }

    #[\Override]
    public function save(FormInterface $form, InvoiceMode $mode, ?int $paymentTermDays): void
    {
        $this->settings[$form] = [$mode, $paymentTermDays];
    }

    #[\Override]
    public function remindersOf(FormInterface $form): ReminderSchedule
    {
        return $this->reminders[$form] ?? ReminderSchedule::none();
    }

    #[\Override]
    public function saveReminders(FormInterface $form, ReminderSchedule $reminders): void
    {
        $this->reminders[$form] = $reminders;
    }

    #[\Override]
    public function anySendsInvoices(): bool
    {
        foreach ($this->settings as [$mode]) {
            if ($mode->sendsInvoices()) {
                return true;
            }
        }

        return false;
    }

    #[\Override]
    public function anyInvoicesOnPlacement(): bool
    {
        foreach ($this->settings as [$mode]) {
            if ($mode === InvoiceMode::OnPlacement) {
                return true;
            }
        }

        return false;
    }
}
