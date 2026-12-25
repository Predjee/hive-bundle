<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Discount\Application\Admin;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Discount\Application\Admin\DiscountTerms;
use Yiggle\Hive\Discount\Application\Admin\Input\DiscountTermsInput;
use Yiggle\Hive\Discount\Application\Admin\InvalidDiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountType;

final class DiscountTermsTest extends TestCase
{
    public function testAPercentageIsWholeAndAFixedAmountIsInMinor(): void
    {
        self::assertSame(15, DiscountTerms::fromInput(new DiscountTermsInput(
            type: DiscountType::Percentage,
            value: '14.6',
        ))->value);
        $fixed = DiscountTerms::fromInput(new DiscountTermsInput(
            type: DiscountType::Fixed,
            value: '12.50',
        ));
        self::assertSame(DiscountType::Fixed, $fixed->type);
        self::assertSame(1250, $fixed->value);
    }

    public function testFormsActiveStateAndDatesAreRead(): void
    {
        $terms = DiscountTerms::fromInput(new DiscountTermsInput(
            value: 10,
            forms: ['a', '', 7, 'b'],
            active: false,
            validFrom: '2027-01-01T00:00:00',
            validUntil: ' ',
        ));

        self::assertSame(['a', 'b'], $terms->forms);
        self::assertFalse($terms->active);
        self::assertEquals(new \DateTimeImmutable('2027-01-01'), $terms->validFrom);
        self::assertNull($terms->validUntil);
        self::assertTrue(DiscountTerms::fromInput(new DiscountTermsInput(
            value: 10,
        ))->active, 'A new code is active unless the editor says otherwise.');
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
            DiscountTerms::fromInput(new DiscountTermsInput(...$data));
            self::fail('The terms must be refused.');
        } catch (InvalidDiscountCode $exception) {
            self::assertSame($property, $exception->property);
            self::assertSame('yiggle_hive.commerce.discount_codes.' . $reason, $exception->getMessage());
        }
    }
}
