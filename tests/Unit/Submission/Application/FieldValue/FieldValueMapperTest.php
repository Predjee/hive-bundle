<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application\FieldValue;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\TranslatableMessage;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Tests\Support\Submission\FieldValueMappers;

final class FieldValueMapperTest extends TestCase
{
    private const array OPTIONS = [[
        'value' => 'a',
        'label' => 'Apple',
    ], [
        'value' => 'b',
        'label' => 'Banana',
    ]];

    private const array ROWS = [[
        'name' => 'first',
        'label' => 'First name',
        'width' => 6,
    ], [
        'name' => 'size',
        'label' => 'Size',
        'options' => [[
            'value' => 'm',
            'label' => 'Medium',
        ]],
    ]];

    /**
     * @return iterable<string, array{mixed, array<string, mixed>, list<mixed>, list<array<string, mixed>>, mixed}>
     */
    public static function answers(): iterable
    {
        yield 'nothing' => [null, [], [], [], null];
        yield 'an empty text' => ['', [], self::OPTIONS, [], ''];
        yield 'a text' => ['hello', [], [], [], 'hello'];
        yield 'an option by its label' => ['b', [], self::OPTIONS, [], 'Banana'];
        yield 'a value outside the options' => ['c', [], self::OPTIONS, [], 'c'];
        yield 'a number matching an option' => [1, [], [[
            'value' => '1',
            'label' => 'One',
        ]], [], 'One'];
        yield 'yes with its own label' => [true, [
            'yesLabel' => 'Sure',
        ], [], [], 'Sure'];
        yield 'no with the receipt label first' => ['0', [
            'noLabel' => 'Nope',
            'receiptLabelNo' => 'Not wanted',
        ], [], [], 'Not wanted'];
        yield 'one child is a number' => [1, [
            'type' => CoreFieldType::INTEGER,
        ], [], [], 1];
        yield 'none as well' => ['0', [
            'type' => CoreFieldType::INTEGER,
        ], [], [], '0'];
        yield 'a ticked box however it was stored' => ['1', [
            'type' => CoreFieldType::CHECKBOX,
            'yesLabel' => 'Ticked',
        ], [], [], 'Ticked'];
        yield 'a number in a row' => [[[
            'age' => 1,
        ]], [], [], [[
            'name' => 'age',
            'label' => 'Age',
            'type' => CoreFieldType::INTEGER,
        ]], [[[
            'label' => 'Age',
            'value' => 1,
            'width' => 12,
        ]]]];
        yield 'a list of options' => [['a', 'b', 'z'], [], self::OPTIONS, [], 'Apple, Banana, z'];
        yield 'a list without options' => [['x', 3, ['nested']], [], [], [], 'x, 3'];
        yield 'an empty list' => [[], [], [], [], ''];
        yield 'files by name' => [[[
            'id' => str_repeat('a', 32),
            'name' => 'cv.pdf',
            'size' => 10,
            'mimeType' => 'application/pdf',
        ]], [], [], [], ['cv.pdf']];
        yield 'a map without rows' => [[
            'k' => 'v',
        ], [], [], [], [
            'k' => 'v',
        ]];
        yield 'a row, its unknown keys last' => [[
            'size' => 'm',
            'extra' => ['p', 'q'],
            'first' => 'Ann',
        ], [], [], self::ROWS, [[
            'label' => 'First name',
            'value' => 'Ann',
            'width' => 6,
        ], [
            'label' => 'Size',
            'value' => 'Medium',
            'width' => 12,
        ], [
            'label' => 'Extra',
            'value' => 'p, q',
            'width' => 12,
        ]]];
        yield 'several options in a row by their labels' => [[[
            'first' => 'Mia',
            'size' => ['m', 'gone'],
        ]], [], [], self::ROWS, [[[
            'label' => 'First name',
            'value' => 'Mia',
            'width' => 6,
        ], [
            'label' => 'Size',
            'value' => 'Medium, gone',
            'width' => 12,
        ]]]];
        yield 'rows, a scalar entry kept' => [[[
            'first' => 'Bo',
            'size' => [
                'x' => ['y'],
            ],
        ], 'loose'], [], [], self::ROWS, [[[
            'label' => 'First name',
            'value' => 'Bo',
            'width' => 6,
        ], [
            'label' => 'Size',
            'value' => '{"x":["y"]}',
            'width' => 12,
        ]], 'loose']];
    }

    /**
     * @param array<string, mixed>             $config
     * @param list<mixed>                      $options
     * @param list<array<string, mixed>>       $rows
     */
    #[DataProvider('answers')]
    public function testAnAnswerReadsAsThePersonChoseIt(mixed $value, array $config, array $options, array $rows, mixed $expected): void
    {
        self::assertSame($expected, FieldValueMappers::core()->mapFromConfig($value, $config, $options, $rows));
    }

    public function testYesAndNoWithoutLabelsAreTranslated(): void
    {
        $mapper = FieldValueMappers::core();

        foreach ([[true, 'yes'], [1, 'yes'], ['1', 'yes'], [false, 'no'], [0, 'no']] as [$value, $word]) {
            $mapped = $mapper->mapFromConfig($value, []);
            self::assertInstanceOf(TranslatableMessage::class, $mapped);
            self::assertSame('yiggle_hive.form.value.' . $word, $mapped->getMessage());
        }
    }
}
