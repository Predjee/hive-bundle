<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Tax\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tax\Domain\Model\TaxIdCheck;

final class CustomerTaxProfileTest extends TestCase
{
    /**
     * @return iterable<string, array{CustomerTaxProfile, bool}>
     */
    public static function buyers(): iterable
    {
        yield 'a consumer' => [new CustomerTaxProfile('NL'), false];
        yield 'a business without a tax id' => [new CustomerTaxProfile('NL', true, 'Acme BV'), false];
        yield 'a business without a name' => [new CustomerTaxProfile('NL', true, null, 'NL123456789B01', TaxIdCheck::Verified), false];
        yield 'an unknown tax id' => [new CustomerTaxProfile('NL', true, 'Acme BV', 'NL123456789B01', TaxIdCheck::NotRegistered), false];
        yield 'a verified tax id' => [new CustomerTaxProfile('NL', true, 'Acme BV', 'NL123456789B01', TaxIdCheck::Verified), true];
        yield 'a register that cannot answer' => [new CustomerTaxProfile('NL', true, 'Acme BV', 'NL123456789B01', TaxIdCheck::Unavailable), true];
        yield 'a country without a register' => [new CustomerTaxProfile('US', true, 'Acme Inc', '12-3456789', TaxIdCheck::FormatOnly), true];
    }

    #[DataProvider('buyers')]
    public function testOnlyANamedBusinessWithATaxIdIsIdentified(CustomerTaxProfile $customer, bool $identified): void
    {
        self::assertSame($identified, $customer->isIdentifiedBusiness());
    }
}
