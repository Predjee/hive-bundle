<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Domain\FieldType;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;

final class FieldSettingTest extends TestCase
{
    public function testAMoneySettingIsAPositiveAmountInCents(): void
    {
        self::assertSame([
            'name' => 'price',
            'type' => AdminFieldTypeInterface::MONEY_TYPE,
            'meta' => [
                'title' => 'app.price',
            ],
            'params' => [[
                'name' => 'min',
                'value' => '0',
            ], [
                'name' => 'step',
                'value' => '0.01',
            ]],
            AdminFieldTypeInterface::PART => 'price',
            'colspan' => 4,
        ], FieldSetting::money('price', 'app.price')->partOf('price')->colspan(4)->toArray());
    }

    public function testASettingWithoutTitleHasNoMeta(): void
    {
        self::assertSame([
            'name' => 'label',
            'type' => 'text_line',
            'mandatory' => true,
        ], FieldSetting::textLine('label')->mandatory()->toArray());
    }

    public function testASelectOffersItsChoicesAsValues(): void
    {
        $setting = FieldSetting::singleSelect('mode', 'app.mode', [
            'a' => 'app.mode.a',
        ])->infoText('app.mode.info')->toArray();

        self::assertSame([[
            'name' => 'values',
            'type' => 'collection',
            'value' => [[
                'name' => 'a',
                'title' => 'app.mode.a',
            ]],
        ]], $setting['params']);
        self::assertSame([
            'title' => 'app.mode',
            'info_text' => 'app.mode.info',
        ], $setting['meta']);
    }

    public function testABlockListsTheSettingsOfEachKindAndKeepsArraysAsTheyAre(): void
    {
        $other = [
            'name' => 'raw',
            'type' => 'number',
        ];

        self::assertSame([[
            'name' => 'rows',
            'type' => 'block',
            'meta' => [
                'title' => 'app.rows',
            ],
            'types' => [
                'row' => [
                    'meta' => [
                        'title' => 'app.row',
                    ],
                    'properties' => [[
                        'name' => 'label',
                        'type' => 'text_line',
                    ], $other],
                ],
            ],
        ]], FieldSetting::list(FieldSetting::block('rows', 'app.rows', [
            'row' => [
                'title' => 'app.row',
                'settings' => [FieldSetting::textLine('label'), $other],
            ],
        ])));
    }
}
