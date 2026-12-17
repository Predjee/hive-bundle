<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Domain\Shop;

/**
 * Where customers who pay by transfer send the money: an IBAN, or a domestic account where no IBAN exists.
 *
 * @internal
 */
final readonly class BankAccount
{
    public const int MAX_ACCOUNT_NUMBER_LENGTH = 34;

    public const int MAX_BANK_CODE_LENGTH = 20;

    public const int MAX_BANK_NAME_LENGTH = 80;

    /**
     * Countries whose banks take part in SEPA credit transfers, which only know IBANs.
     */
    public const array SEPA_COUNTRIES = [
        'AD', 'AL', 'AT', 'BE', 'BG', 'CH', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GB', 'GG', 'GI', 'GR', 'HR',
        'HU', 'IE', 'IM', 'IS', 'IT', 'JE', 'LI', 'LT', 'LU', 'LV', 'MC', 'MD', 'ME', 'MK', 'MT', 'NL', 'NO', 'PL', 'PT',
        'RO', 'SE', 'SI', 'SK', 'SM', 'VA',
    ];

    private function __construct(
        public ?string $iban,
        public ?string $bic,
        public ?string $accountNumber,
        public ?string $bankCode,
        public ?string $bankName,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function iban(string $iban, ?string $bic = null): self
    {
        $iban = self::compact($iban);
        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D', $iban) !== 1 || ! self::hasValidChecksum($iban)) {
            throw new \InvalidArgumentException('This is not a valid IBAN.');
        }

        return new self($iban, self::bic($bic), null, null, null);
    }

    /**
     * The BIC lets payers abroad reach the account.
     *
     * @throws \InvalidArgumentException
     */
    public static function domestic(string $accountNumber, ?string $bankCode = null, ?string $bankName = null, ?string $bic = null): self
    {
        $accountNumber = trim($accountNumber);
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9 .\/-]{3,' . (self::MAX_ACCOUNT_NUMBER_LENGTH - 1) . '}$/D', $accountNumber) !== 1) {
            throw new \InvalidArgumentException('This is not a valid account number.');
        }
        if ($bankCode !== null && preg_match('/^[A-Za-z0-9][A-Za-z0-9 .\/-]{0,' . (self::MAX_BANK_CODE_LENGTH - 1) . '}$/D', $bankCode) !== 1) {
            throw new \InvalidArgumentException('This is not a valid bank code.');
        }
        if ($bankName !== null && ($bankName === '' || mb_strlen($bankName) > self::MAX_BANK_NAME_LENGTH)) {
            throw new \InvalidArgumentException('A bank name holds 1 to 80 characters.');
        }

        return new self(null, self::bic($bic), $accountNumber, $bankCode, $bankName);
    }

    /**
     * A domestic number in a SEPA country is a typo or an old national format, never what a payer can use.
     */
    public static function requiresIban(string $country): bool
    {
        return \in_array($country, self::SEPA_COUNTRIES, true);
    }

    /**
     * Two letters and two digits are how every IBAN starts; a domestic number never does.
     */
    public static function looksLikeIban(string $input): bool
    {
        return preg_match('/^[A-Z]{2}\d{2}/', self::compact($input)) === 1;
    }

    public function isIban(): bool
    {
        return $this->iban !== null;
    }

    public function formattedNumber(): string
    {
        return $this->iban === null ? (string) $this->accountNumber : implode(' ', str_split($this->iban, 4));
    }

    private static function bic(?string $bic): ?string
    {
        if ($bic === null) {
            return null;
        }
        $bic = self::compact($bic);
        if (preg_match('/^[A-Z]{4}[A-Z]{2}[A-Z0-9]{2}([A-Z0-9]{3})?$/D', $bic) !== 1) {
            throw new \InvalidArgumentException('This is not a valid BIC.');
        }

        return $bic;
    }

    private static function compact(string $input): string
    {
        return strtoupper((string) preg_replace('/[\s.-]+/', '', $input));
    }

    private static function hasValidChecksum(string $iban): bool
    {
        $digits = '';
        foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $character) {
            $digits .= ctype_digit($character) ? $character : (string) (\ord($character) - 55);
        }

        // Piecewise, because the number is far larger than an integer.
        $remainder = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $remainder = (int) ($remainder . $chunk) % 97;
        }

        return $remainder === 1;
    }
}
