<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\Draft\FormChanges;

final class FormChangesTest extends TestCase
{
    private const array LIVE = [
        'id' => 'p',
        'value_name' => 'Classic',
        'value_note' => null,
        'price' => '20.00',
        'stock' => 5,
        'enabled' => true,
        'categories' => [],
        'variants' => [[
            'id' => 'a',
            'sku' => 'A',
            'stock' => 2,
        ], [
            'id' => 'b',
            'sku' => 'B',
            'stock' => 3,
        ]],
    ];

    public function testTheSameFormIsNoChange(): void
    {
        $sent = self::LIVE;
        // Sulu leaves empty fields out, and the shop sold one meanwhile.
        unset($sent['value_note'], $sent['categories']);
        $sent['stock'] = 4;

        self::assertTrue(FormChanges::between(self::LIVE, $sent)->isEmpty());
    }

    public function testOnlyWhatWasTouchedIsLaidOverWhatIsLiveThen(): void
    {
        $wanted = [
            'value_name' => 'Classic II',
            'enabled' => false,
            'variants' => [[
                'id' => 'b',
                'sku' => 'B2',
                'stock' => 3,
            ], [
                'sku' => 'C',
            ]],
        ] + self::LIVE;
        $changes = FormChanges::fromArray(json_decode((string) json_encode(FormChanges::between(self::LIVE, $wanted)->toArray()), true));

        $then = [
            'price' => '25.00',
            'stock' => 1,
            'variants' => [...self::LIVE['variants'], [
                'id' => 'd',
                'sku' => 'D',
            ]],
        ] + self::LIVE;
        $form = $changes->on($then);

        self::assertSame(['Classic II', '25.00', 1, false], [$form['value_name'], $form['price'], $form['stock'], $form['enabled']]);
        self::assertSame(['B2', 'D', 'C'], array_column($form['variants'], 'sku'), 'A was removed, D was made meanwhile.');
        self::assertSame(3, $form['variants'][0]['stock']);
    }

    public function testAnotherOrderIsAChange(): void
    {
        $changes = FormChanges::between(self::LIVE, [
            'variants' => array_reverse(self::LIVE['variants']),
        ] + self::LIVE);

        self::assertFalse($changes->isEmpty());
        self::assertSame(['b', 'a'], array_column($changes->on(self::LIVE)['variants'], 'id'));
    }
}
