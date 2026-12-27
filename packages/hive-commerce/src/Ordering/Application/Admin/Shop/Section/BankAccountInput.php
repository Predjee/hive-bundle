<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop\Section;

use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsInput;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;

/**
 * The bank account the form describes, each part checked in turn so the reason names the field it is about.
 *
 * @internal
 */
final class BankAccountInput
{
    private function __construct()
    {
    }

    /**
     * An IBAN ignores the bank code and name.
     *
     * @throws \Yiggle\Hive\Ordering\Application\Admin\Shop\InvalidShopSettings
     */
    public static function of(?BankAccount $current, ShopSettingsInput $input, string $country): ?BankAccount
    {
        $number = $input->textOr('bankAccount', 42, $current?->formattedNumber());
        if ($number === null) {
            return null;
        }
        $bic = $input->textOr('bic', 11, $current?->bic);
        if (BankAccount::looksLikeIban($number)) {
            self::valid(static fn (): BankAccount => BankAccount::iban($number), 'bankAccount', 'iban');

            return self::valid(static fn (): BankAccount => BankAccount::iban($number, $bic), 'bic', 'bic');
        }
        if (BankAccount::requiresIban($country)) {
            throw ShopSettingsInput::invalid('bankAccount', 'iban_required');
        }
        self::valid(static fn (): BankAccount => BankAccount::domestic($number), 'bankAccount', 'account_number');
        $bankCode = $input->textOr('bankCode', BankAccount::MAX_BANK_CODE_LENGTH, $current?->bankCode);
        $bankName = $input->textOr('bankName', BankAccount::MAX_BANK_NAME_LENGTH, $current?->bankName);
        self::valid(static fn (): BankAccount => BankAccount::domestic($number, $bankCode), 'bankCode', 'bank_code');
        self::valid(static fn (): BankAccount => BankAccount::domestic($number, $bankCode, $bankName), 'bankName', 'bank_name');

        return self::valid(static fn (): BankAccount => BankAccount::domestic($number, $bankCode, $bankName, $bic), 'bic', 'bic');
    }

    /**
     * @param \Closure(): BankAccount $account
     */
    private static function valid(\Closure $account, string $field, string $error): BankAccount
    {
        try {
            return $account();
        } catch (\InvalidArgumentException) {
            throw ShopSettingsInput::invalid($field, $error);
        }
    }
}
