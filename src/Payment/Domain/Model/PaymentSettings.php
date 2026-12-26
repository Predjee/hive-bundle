<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * Who buys and from where only when that differs from the shop settings.
 *
 * @api
 */
#[ORM\Embeddable]
final class PaymentSettings
{
    private const string CURRENCY_PATTERN = '/^[A-Z]{3}$/D';

    #[ORM\Column(name: 'currency', type: 'string', length: 3, options: [
        'default' => 'EUR',
    ])]
    private string $currency;

    #[ORM\Embedded(class: FixedAmount::class, columnPrefix: false)]
    private FixedAmount $fixedAmount;

    #[ORM\Column(name: 'discount_codes_enabled', type: 'boolean', options: [
        'default' => false,
    ])]
    private bool $discountCodesEnabled = false;

    #[ORM\Column(name: 'show_receipt', type: 'boolean')]
    private bool $showReceipt = false;

    #[ORM\Column(name: 'buyers', length: 30, nullable: true, enumType: Buyers::class)]
    private ?Buyers $buyers = null;

    #[ORM\Column(name: 'sales_region', length: 20, nullable: true, enumType: SalesRegion::class)]
    private ?SalesRegion $salesRegion = null;

    #[ORM\Embedded(class: TransferOffer::class, columnPrefix: false)]
    private TransferOffer $transfer;

    /**
     * The mode and the money; what else a form decides follows with its own `with*()`.
     */
    public function __construct(
        #[ORM\Column(name: 'payment_mode', length: 50, enumType: PaymentMode::class)]
        private PaymentMode $paymentMode = PaymentMode::Offline,
        #[ORM\Column(name: 'payment_provider', type: 'string', length: 255, nullable: true)]
        private ?string $paymentProvider = null,
        string $currency = 'EUR',
        ?string $fixedAmount = null,
    ) {
        $this->currency = self::currency($currency);
        $this->fixedAmount = new FixedAmount($fixedAmount);
        $this->transfer = new TransferOffer();
    }

    /**
     * Online when the installation has exactly one provider, offline otherwise: with several an online default would
     * leave the form unsaveable until the editor picks one.
     *
     * @param list<string> $enabledProviders aliases of the payment providers enabled for the installation
     */
    public static function defaultFor(array $enabledProviders, string $currency = 'EUR'): self
    {
        if (\count($enabledProviders) !== 1) {
            return new self(PaymentMode::Offline, currency: $currency);
        }

        return new self(PaymentMode::Online, $enabledProviders[0], $currency);
    }

    public function getPaymentMode(): PaymentMode
    {
        return $this->paymentMode;
    }

    public function getPaymentProvider(): ?string
    {
        return $this->paymentProvider;
    }

    /**
     * ISO 4217, for example "EUR".
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Two decimals ("10.50").
     */
    public function getFixedAmount(): ?string
    {
        return $this->fixedAmount->amount();
    }

    public function getFixedAmountWithTax(): FixedAmount
    {
        return $this->fixedAmount;
    }

    public function isDiscountCodesEnabled(): bool
    {
        return $this->discountCodesEnabled;
    }

    public function getShowReceipt(): bool
    {
        return $this->showReceipt;
    }

    /**
     * Null while it follows the shop settings.
     */
    public function getBuyers(): ?Buyers
    {
        return $this->buyers;
    }

    /**
     * Null while it follows the shop settings.
     */
    public function getSalesRegion(): ?SalesRegion
    {
        return $this->salesRegion;
    }

    /**
     * Whether a business buyer on an online form may pay by bank transfer after the invoice instead.
     */
    public function allowsBusinessTransfer(): bool
    {
        return $this->paymentMode === PaymentMode::Online && $this->transfer->toBusinesses;
    }

    public function getTransfer(): TransferOffer
    {
        return $this->transfer;
    }

    /**
     * Whether some of its orders may be paid outside the site, so an editor records the money.
     */
    public function takesOfflinePayments(): bool
    {
        return $this->paymentMode === PaymentMode::Offline || $this->allowsBusinessTransfer();
    }

    public function isBusinessTransferAllowed(): bool
    {
        return $this->transfer->toBusinesses;
    }

    public function hasOwnCustomers(): bool
    {
        return $this->buyers !== null || $this->salesRegion !== null;
    }

    public function withPaymentMode(PaymentMode $paymentMode): self
    {
        $clone = clone $this;
        $clone->paymentMode = $paymentMode;

        return $clone;
    }

    public function withPaymentProvider(?string $paymentProvider): self
    {
        $clone = clone $this;
        $clone->paymentProvider = $paymentProvider;

        return $clone;
    }

    public function withBusinessTransferAllowed(bool $allowed): self
    {
        return $this->withTransfer(new TransferOffer($allowed, $this->transfer->toEveryone, $this->transfer->upToMinor));
    }

    public function withTransfer(TransferOffer $transfer): self
    {
        $clone = clone $this;
        $clone->transfer = $transfer;

        return $clone;
    }

    public function withCurrency(string $currency): self
    {
        $clone = clone $this;
        $clone->currency = self::currency($currency);

        return $clone;
    }

    /**
     * Accepts a comma or a dot; an empty string clears the amount.
     */
    public function withFixedAmount(?string $fixedAmount): self
    {
        $clone = clone $this;
        $clone->fixedAmount = $this->fixedAmount->withAmount($fixedAmount);

        return $clone;
    }

    public function withFixedAmountTax(?TaxCategory $taxCategory, bool $pricesExcludeTax): self
    {
        $clone = clone $this;
        $clone->fixedAmount = $this->fixedAmount->withTax($taxCategory, $pricesExcludeTax);

        return $clone;
    }

    public function withDiscountCodesEnabled(bool $discountCodesEnabled): self
    {
        $clone = clone $this;
        $clone->discountCodesEnabled = $discountCodesEnabled;

        return $clone;
    }

    public function withShowReceipt(bool $showReceipt): self
    {
        $clone = clone $this;
        $clone->showReceipt = $showReceipt;

        return $clone;
    }

    /**
     * Both or neither, so a form never half follows the shop.
     */
    public function withOwnCustomers(Buyers $buyers, SalesRegion $salesRegion): self
    {
        $clone = clone $this;
        $clone->buyers = $buyers;
        $clone->salesRegion = $salesRegion;

        return $clone;
    }

    public function withShopCustomers(): self
    {
        $clone = clone $this;
        $clone->buyers = null;
        $clone->salesRegion = null;

        return $clone;
    }

    private static function currency(string $currency): string
    {
        if (preg_match(self::CURRENCY_PATTERN, $currency) !== 1) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a three-letter ISO 4217 currency code.', $currency));
        }

        return $currency;
    }
}
