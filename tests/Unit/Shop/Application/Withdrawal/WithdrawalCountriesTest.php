<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shop\Application\Withdrawal;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalCountries;

final class WithdrawalCountriesTest extends TestCase
{
    public function testEverybodyMayWithdrawUntilTheShopNamesCountries(): void
    {
        $business = self::createStub(BusinessProfileInterface::class);
        $business->method('country')->willReturn('NL');

        self::assertTrue(new WithdrawalCountries($business)->includes('US'));
        $some = new WithdrawalCountries($business, ['NL', 'DE']);
        self::assertTrue($some->includes('DE'));
        self::assertFalse($some->includes('US'));
        self::assertTrue($some->includes(null), 'A shop that asks no country sells at home.');
    }
}
