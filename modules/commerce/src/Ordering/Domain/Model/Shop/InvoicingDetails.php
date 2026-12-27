<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model\Shop;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Shop\ElectronicAddress;
use Yiggle\Hive\Ordering\Domain\Shop\InvoiceNumberFormat;

/**
 * How invoices are numbered, and where buyers reply to them by mail or send electronic invoices.
 *
 * @internal
 */
#[ORM\Embeddable]
final class InvoicingDetails
{
    #[ORM\Column(name: 'invoice_prefix', type: 'string', length: 12)]
    private string $invoicePrefix = '';

    #[ORM\Column(name: 'invoice_number_with_year', type: 'boolean')]
    private bool $invoiceNumberWithYear = true;

    #[ORM\Column(name: 'invoice_number_digits', type: 'integer')]
    private int $invoiceNumberDigits = 5;

    #[ORM\Column(name: 'invoice_email', type: 'string', length: 180, nullable: true)]
    private ?string $invoiceEmail = null;

    #[ORM\Column(name: 'electronic_address', type: 'string', length: ElectronicAddress::MAX_LENGTH, nullable: true)]
    private ?string $electronicAddress = null;

    public function numberFormat(): InvoiceNumberFormat
    {
        return new InvoiceNumberFormat($this->invoicePrefix, $this->invoiceNumberWithYear, $this->invoiceNumberDigits);
    }

    public function invoiceEmail(): ?string
    {
        return $this->invoiceEmail;
    }

    /**
     * Null when it is derived from the registration numbers.
     */
    public function givenElectronicAddress(): ?ElectronicAddress
    {
        return $this->electronicAddress === null ? null : ElectronicAddress::tryFrom($this->electronicAddress);
    }

    public function withNumberFormat(InvoiceNumberFormat $format): self
    {
        $details = clone $this;
        $details->invoicePrefix = $format->prefix;
        $details->invoiceNumberWithYear = $format->withYear;
        $details->invoiceNumberDigits = $format->digits;

        return $details;
    }

    public function withInvoiceEmail(?string $email): self
    {
        $details = clone $this;
        $details->invoiceEmail = $email;

        return $details;
    }

    public function withElectronicAddress(?ElectronicAddress $address): self
    {
        $details = clone $this;
        $details->electronicAddress = $address?->toString();

        return $details;
    }

    /**
     * To compare before and after a change.
     *
     * @return array<string, string|int|bool|null>
     */
    public function values(): array
    {
        return [
            'invoiceEmail' => $this->invoiceEmail,
            'electronicAddress' => $this->electronicAddress,
            'invoicePrefix' => $this->invoicePrefix,
            'invoiceNumberWithYear' => $this->invoiceNumberWithYear,
            'invoiceNumberDigits' => $this->invoiceNumberDigits,
        ];
    }
}
