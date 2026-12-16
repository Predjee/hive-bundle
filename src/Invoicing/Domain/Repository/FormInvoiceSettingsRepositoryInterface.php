<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;

/**
 * The answer to "Send an invoice?" per form; a form without one sends none.
 *
 * @internal
 */
interface FormInvoiceSettingsRepositoryInterface
{
    public function modeOf(FormInterface $form): InvoiceMode;

    public function save(FormInterface $form, InvoiceMode $mode): void;

    public function anySendsInvoices(): bool;
}
