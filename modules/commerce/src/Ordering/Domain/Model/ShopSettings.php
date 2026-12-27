<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\Shop\BusinessDetails;
use Yiggle\Hive\Ordering\Domain\Model\Shop\InvoicingDetails;
use Yiggle\Hive\Ordering\Domain\Model\Shop\PaymentDetails;
use Yiggle\Hive\Ordering\Domain\Model\Shop\TaxProfile;
use Yiggle\Hive\Ordering\Domain\Shop\ElectronicAddress;

/**
 * One record per installation, in sections that each keep their own rules: the business, payment, tax and invoicing
 * details. The time zone is the shop's, for every date an invoice shows.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_settings')]
final class ShopSettings
{
    public const int ID = 1;

    /**
     * The changes list them in this order.
     */
    private const array VALUE_ORDER = [
        'companyName', 'address', 'postalCode', 'city', 'country', 'subdivision', 'taxNumber', 'chamberOfCommerceNumber',
        'bankAccount', 'invoiceEmail', 'electronicAddress', 'paymentTermDays', 'paymentReferenceScheme', 'timeZone',
        'chargesTax', 'checkVatNumbers', 'buyers', 'salesRegion', 'aboveEuThreshold', 'vatRegistrationsOutsideEu',
        'invoicePrefix', 'invoiceNumberWithYear', 'invoiceNumberDigits',
    ];

    #[ORM\Id]
    #[ORM\Column(name: 'id', type: 'integer')]
    private int $id = self::ID;

    #[ORM\Embedded(class: BusinessDetails::class, columnPrefix: false)]
    private BusinessDetails $business;

    #[ORM\Embedded(class: PaymentDetails::class, columnPrefix: false)]
    private PaymentDetails $payment;

    #[ORM\Embedded(class: TaxProfile::class, columnPrefix: false)]
    private TaxProfile $tax;

    #[ORM\Embedded(class: InvoicingDetails::class, columnPrefix: false)]
    private InvoicingDetails $invoicing;

    /**
     * Empty for the application's time zone.
     */
    #[ORM\Column(name: 'time_zone', type: 'string', length: 64, nullable: true)]
    private ?string $timeZone = null;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->business = new BusinessDetails();
        $this->payment = new PaymentDetails();
        $this->tax = new TaxProfile();
        $this->invoicing = new InvoicingDetails();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function business(): BusinessDetails
    {
        return $this->business;
    }

    public function payment(): PaymentDetails
    {
        return $this->payment;
    }

    public function tax(): TaxProfile
    {
        return $this->tax;
    }

    public function invoicing(): InvoicingDetails
    {
        return $this->invoicing;
    }

    public function changeBusiness(BusinessDetails $business): void
    {
        $this->business = $business;
    }

    public function changePayment(PaymentDetails $payment): void
    {
        $this->payment = $payment;
    }

    public function changeTax(TaxProfile $tax): void
    {
        $this->tax = $tax;
    }

    public function changeInvoicing(InvoicingDetails $invoicing): void
    {
        $this->invoicing = $invoicing;
    }

    /**
     * The address given, else the one the registration numbers imply; a tax number only counts while tax is charged.
     */
    public function electronicAddress(): ?ElectronicAddress
    {
        return $this->invoicing->givenElectronicAddress() ?? ElectronicAddress::derivedFor(
            $this->business->country(),
            $this->business->chamberOfCommerceNumber(),
            $this->tax->chargesTax() ? $this->business->taxNumber() : null,
        );
    }

    /**
     * Invoice dates, due dates and overdue are days of the seller's calendar, not of the server's.
     */
    public function getTimeZone(): \DateTimeZone
    {
        return new \DateTimeZone($this->timeZone ?? date_default_timezone_get());
    }

    public function getGivenTimeZone(): ?string
    {
        return $this->timeZone;
    }

    public function changeTimeZone(?\DateTimeZone $timeZone): void
    {
        $this->timeZone = $timeZone?->getName();
    }

    /**
     * Midnight of the seller's day on which the instant falls.
     */
    public function calendarDay(\DateTimeImmutable $instant): \DateTimeImmutable
    {
        return $instant->setTimezone($this->getTimeZone())->setTime(0, 0);
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(\DateTimeImmutable $now): void
    {
        $this->updatedAt = $now;
    }

    /**
     * To compare before and after a change.
     *
     * @return array<string, string|int|bool|null>
     */
    public function values(): array
    {
        $values = [
            ...$this->business->values(),
            ...$this->payment->values(),
            ...$this->tax->values(),
            ...$this->invoicing->values(),
            'timeZone' => $this->timeZone,
        ];

        return array_replace(array_fill_keys(self::VALUE_ORDER, null), $values);
    }
}
