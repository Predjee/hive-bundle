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
    ) {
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
}
