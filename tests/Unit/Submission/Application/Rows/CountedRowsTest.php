<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application\Rows;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Submission\Application\Rows\CountedRows;

final class CountedRowsTest extends TestCase
{
    public function testEveryNumberIsThatManyRows(): void
    {
        $rows = $this->group(false)->rows([
            'counts' => [
                'floor' => '2',
                'balcony' => '1',
                'gone' => '5',
                'drink' => '',
            ],
        ]);

        self::assertSame([[
            'ticket' => 'floor',
        ], [
            'ticket' => 'floor',
        ], [
            'ticket' => 'balcony',
        ]], $rows);
        self::assertSame([
            'floor' => 2,
            'balcony' => 1,
        ], $this->group(false)->counts($rows));
    }

    public function testWhatGoesOnTopComesWithTheOthersAndTheRestByItself(): void
    {
        $rows = $this->group(true)->rows([
            'counts' => [
                'floor' => 1,
                'drink' => 2,
            ],
        ]);

        self::assertSame([[
            'ticket' => ['floor', 'drink'],
        ], [
            'ticket' => ['drink'],
        ]], $rows);
    }

    public function testRowsStayRowsAndNonsenseIsNothing(): void
    {
        $rows = [[
            'ticket' => 'floor',
        ]];
        self::assertSame($rows, $this->group(false)->rows($rows));
        self::assertSame([], $this->group(false)->rows('x'));
        self::assertSame([], $this->group(false)->rows([
            'counts' => [
                'floor' => '-3',
                'balcony' => ['x'],
            ],
        ]));
        self::assertCount(1000, $this->group(false)->rows([
            'counts' => [
                'floor' => '99999999',
            ],
        ]));
    }

    public function testNumbersCannotAnswerMoreThanOneQuestion(): void
    {
        self::assertNull(CountedRows::of([
            'presentation' => 'counts',
            'rowFields' => [[
                'type' => 'text',
                'name' => 'name',
            ], [
                'type' => 'choice_with_price',
                'name' => 'ticket',
            ]],
        ]));
    }

    private function group(bool $multiple): CountedRows
    {
        $option = static fn (string $value, bool $onTop = false): array => [
            'label' => $value,
            'value' => $value,
            'onTop' => $onTop,
        ];

        return CountedRows::of([
            'presentation' => 'counts',
            'rowFields' => [[
                'type' => 'choice_with_price',
                'name' => 'ticket',
                'multiple' => $multiple,
                'options' => [$option('floor'), $option('balcony'), $option('drink', true)],
            ]],
        ]) ?? self::fail();
    }
}
