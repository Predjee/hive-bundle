<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Domain\Shop;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;

final class BankAccountTest extends TestCase
{
    #[DataProvider('validIbans')]
    public function testStoresAnIbanWithoutSpaces(string $input, string $stored): void
    {
        self::assertSame($stored, BankAccount::iban($input)->iban);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function validIbans(): iterable
    {
        yield 'Dutch, with spaces' => ['NL91 ABNA 0417 1643 00', 'NL91ABNA0417164300'];
        yield 'German, lower case' => ['de89370400440532013000', 'DE89370400440532013000'];
        yield 'Belgian, with dashes' => ['BE68-5390-0754-7034', 'BE68539007547034'];
        yield 'Brazilian, outside SEPA' => ['BR1800360305000010009795493C1', 'BR1800360305000010009795493C1'];
    }

    #[DataProvider('invalidIbans')]
    public function testRefusesAnInvalidIban(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BankAccount::iban($input);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIbans(): iterable
    {
        yield 'wrong check digits' => ['NL92ABNA0417164300'];
        yield 'too short' => ['NL91ABNA04'];
        yield 'no country' => ['9191ABNA0417164300'];
        yield 'empty' => [''];
    }

    public function testKeepsAValidBic(): void
    {
        $account = BankAccount::iban('NL91ABNA0417164300', 'abna nl 2a');

        self::assertSame('ABNANL2A', $account->bic);
    }

    public function testRefusesAnInvalidBic(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BankAccount::iban('NL91ABNA0417164300', 'ABNA');
    }

    public function testFormatsAnIbanInGroupsOfFour(): void
    {
        self::assertSame('NL91 ABNA 0417 1643 00', BankAccount::iban('NL91ABNA0417164300')->formattedNumber());
    }

    public function testKeepsADomesticAccountAsWritten(): void
    {
        $account = BankAccount::domestic(' 000123456789 ', '026009593', 'Bank of America', 'BOFAUS3N');

        self::assertFalse($account->isIban());
        self::assertSame('000123456789', $account->formattedNumber());
        self::assertSame('026009593', $account->bankCode);
        self::assertSame('Bank of America', $account->bankName);
        self::assertSame('BOFAUS3N', $account->bic);
    }

    #[DataProvider('invalidDomesticAccounts')]
    public function testRefusesAnInvalidDomesticAccount(string $number, ?string $bankCode, ?string $bankName): void
    {
        $this->expectException(\InvalidArgumentException::class);

        BankAccount::domestic($number, $bankCode, $bankName);
    }

    /**
     * @return iterable<string, array{string, ?string, ?string}>
     */
    public static function invalidDomesticAccounts(): iterable
    {
        yield 'too short' => ['123', null, null];
        yield 'markup' => ['1234<b>', null, null];
        yield 'bank code with markup' => ['123456', '<script>', null];
        yield 'empty bank name' => ['123456', null, ''];
        yield 'bank name too long' => ['123456', null, str_repeat('a', 81)];
    }

    public function testOnlySepaCountriesRequireAnIban(): void
    {
        self::assertTrue(BankAccount::requiresIban('NL'));
        self::assertTrue(BankAccount::requiresIban('CH'));
        self::assertFalse(BankAccount::requiresIban('US'));
        self::assertFalse(BankAccount::requiresIban('BR'));
    }

    public function testTellsAnIbanFromADomesticNumber(): void
    {
        self::assertTrue(BankAccount::looksLikeIban('nl92 abna 0417 1643 00'));
        self::assertFalse(BankAccount::looksLikeIban('000123456789'));
    }
}
