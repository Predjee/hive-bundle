<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Model\Shop;

use Doctrine\ORM\Mapping as ORM;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;

/**
 * How a customer pays by transfer: the bank account, the scheme the payment reference is made with, and the term.
 *
 * @internal
 */
#[ORM\Embeddable]
final class PaymentDetails
{
    public const string DEFAULT_PAYMENT_REFERENCE_SCHEME = 'rf';

    public const int MAX_TERM_DAYS = 365;

    #[ORM\Column(name: 'iban', type: 'string', length: 34, nullable: true)]
    private ?string $iban = null;

    #[ORM\Column(name: 'bic', type: 'string', length: 11, nullable: true)]
    private ?string $bic = null;

    #[ORM\Column(name: 'domestic_account_number', type: 'string', length: BankAccount::MAX_ACCOUNT_NUMBER_LENGTH, nullable: true)]
    private ?string $domesticAccountNumber = null;

    #[ORM\Column(name: 'bank_code', type: 'string', length: BankAccount::MAX_BANK_CODE_LENGTH, nullable: true)]
    private ?string $bankCode = null;

    #[ORM\Column(name: 'bank_name', type: 'string', length: BankAccount::MAX_BANK_NAME_LENGTH, nullable: true)]
    private ?string $bankName = null;

    #[ORM\Column(name: 'payment_term_days', type: 'integer')]
    private int $paymentTermDays = 14;

    #[ORM\Column(name: 'payment_reference_scheme', type: 'string', length: 40, options: [
        'default' => self::DEFAULT_PAYMENT_REFERENCE_SCHEME,
    ])]
    private string $paymentReferenceScheme = self::DEFAULT_PAYMENT_REFERENCE_SCHEME;

    public function bankAccount(): ?BankAccount
    {
        if ($this->iban !== null) {
            return BankAccount::iban($this->iban, $this->bic);
        }

        return $this->domesticAccountNumber === null
            ? null
            : BankAccount::domestic($this->domesticAccountNumber, $this->bankCode, $this->bankName, $this->bic);
    }

    public function paymentTermDays(): int
    {
        return $this->paymentTermDays;
    }

    public function paymentReferenceScheme(): string
    {
        return $this->paymentReferenceScheme;
    }

    public function withBankAccount(?BankAccount $account): self
    {
        $details = clone $this;
        $details->iban = $account?->iban;
        $details->bic = $account?->bic;
        $details->domesticAccountNumber = $account?->accountNumber;
        $details->bankCode = $account?->bankCode;
        $details->bankName = $account?->bankName;

        return $details;
    }

    public function withPaymentTerm(int $days): self
    {
        if ($days < 0 || $days > self::MAX_TERM_DAYS) {
            throw new \InvalidArgumentException('A payment term is 0 to 365 days.');
        }
        $details = clone $this;
        $details->paymentTermDays = $days;

        return $details;
    }

    /**
     * The alias of a registered scheme; the caller checks that it is one.
     */
    public function withPaymentReferenceScheme(string $alias): self
    {
        $details = clone $this;
        $details->paymentReferenceScheme = $alias;

        return $details;
    }

    /**
     * To compare before and after a change.
     *
     * @return array<string, string|int|null>
     */
    public function values(): array
    {
        $account = array_filter(
            [$this->iban ?? $this->domesticAccountNumber, $this->bic, $this->bankCode, $this->bankName],
            static fn (?string $part): bool => $part !== null,
        );

        return [
            'bankAccount' => $account === [] ? null : implode(' · ', $account),
            'paymentTermDays' => $this->paymentTermDays,
            'paymentReferenceScheme' => $this->paymentReferenceScheme,
        ];
    }
}
