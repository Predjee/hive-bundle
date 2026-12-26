<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Discount\Application\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Discount\Application\Admin\DiscountTerms;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Application\Admin\InvalidDiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountConditions;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;

final class DiscountTermsTest extends TestCase
{
    public function testAPercentageIsWholeAndAFixedAmountIsInMinor(): void
    {
        self::assertSame(15, self::terms(self::input(
            type: DiscountType::Percentage,
            value: '14.6',
        ))->value);
        $fixed = self::terms(self::input(
            type: DiscountType::Fixed,
            value: '12.50',
        ));
        self::assertSame(DiscountType::Fixed, $fixed->type);
        self::assertSame(1250, $fixed->value);

        $yen = self::terms(self::input(type: DiscountType::Fixed, value: 500, minimum: 2000), 'JPY');
        self::assertSame([500, 2000], [$yen->value, $yen->conditions->minimumMinor]);
    }

    public function testFormsActiveStateAndDatesAreRead(): void
    {
        $input = self::input(
            value: 10,
            forms: ['a', '', 7, 'b'],
            active: false,
            validFrom: '2027-01-01T00:00:00',
            validUntil: ' ',
        );
        $terms = self::terms($input);

        self::assertSame(['a', 'b'], $terms->forms);
        self::assertFalse($input->isActive());
        self::assertEquals(new \DateTimeImmutable('2027-01-01'), $terms->validFrom);
        self::assertNull($terms->validUntil);
        self::assertTrue(self::input(value: 10)->isActive(), 'A new code is active unless the editor says otherwise.');
    }

    private static function terms(DiscountTermsInput $input, string $currency = 'EUR'): DiscountTerms
    {
        return DiscountTerms::fromInput($input, new SiteClock(), Currency::of($currency));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function refused(): iterable
    {
        yield 'no value' => [[], 'value', 'invalid_value'];
        yield 'zero' => [[
            'value' => '0',
        ], 'value', 'invalid_value'];
        yield 'more than 100 percent' => [[
            'value' => '101',
        ], 'value', 'invalid_value'];
        yield 'a fixed amount below a cent' => [[
            'type' => DiscountType::Fixed,
            'value' => '0.004',
        ], 'value', 'invalid_value'];
        yield 'a date that is none' => [[
            'value' => 10,
            'validFrom' => 'next blursday',
        ], 'validFrom', 'invalid_date'];
        yield 'an end before the start' => [[
            'value' => 10,
            'validFrom' => '2027-02-01',
            'validUntil' => '2027-01-31',
        ], 'validUntil', 'until_before_from'];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('refused')]
    public function testRefusesWhatCannotWork(array $data, string $property, string $reason): void
    {
        try {
            self::terms(self::input(...$data));
            self::fail('The terms must be refused.');
        } catch (InvalidDiscountCode $exception) {
            self::assertSame($property, $exception->property);
            self::assertSame('yiggle_hive.commerce.discount_codes.' . $reason, $exception->getMessage());
        }
    }

    public function testTheAmountItCountsFromIsInMinorAndMayNotBeNegative(): void
    {
        $terms = self::terms(self::input(value: 10, minimum: '49.95', skipsSurcharges: true));

        self::assertSame([4995, false], [$terms->conditions->minimumMinor, $terms->conditions->coversSurcharges]);
        self::assertEquals(new DiscountConditions(), self::terms(self::input(value: 10))->conditions);
        $this->expectExceptionMessage('yiggle_hive.commerce.discount_codes.invalid_minimum');
        self::terms(self::input(value: 10, minimum: -1));
    }

    private static function input(mixed ...$values): DiscountTermsInput
    {
        $input = new DiscountTermsInput();
        foreach ($values as $name => $value) {
            $input->{$name} = $value;
        }

        return $input;
    }
}
