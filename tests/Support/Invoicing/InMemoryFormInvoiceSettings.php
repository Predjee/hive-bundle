<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Repository\FormInvoiceSettingsRepositoryInterface;

final class InMemoryFormInvoiceSettings implements FormInvoiceSettingsRepositoryInterface
{
    /**
     * @var \WeakMap<FormInterface, InvoiceMode>
     */
    private \WeakMap $modes;

    public function __construct()
    {
        $this->modes = new \WeakMap();
    }

    public static function with(FormInterface $form, InvoiceMode $mode): self
    {
        $repository = new self();
        $repository->save($form, $mode);

        return $repository;
    }

    #[\Override]
    public function modeOf(FormInterface $form): InvoiceMode
    {
        return $this->modes[$form] ?? InvoiceMode::Off;
    }

    #[\Override]
    public function save(FormInterface $form, InvoiceMode $mode): void
    {
        $this->modes[$form] = $mode;
    }

    #[\Override]
    public function anySendsInvoices(): bool
    {
        foreach ($this->modes as $mode) {
            if ($mode === InvoiceMode::OnPayment) {
                return true;
            }
        }

        return false;
    }
}
