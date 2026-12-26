<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Form\Domain\Calculation;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Calculation\CalculationSettings;
use Yiggle\Hive\Form\Domain\Calculation\Formula;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;

/**
 * `tests/js/calculation.test.mjs` works out the same examples from the steps in `steps.json`.
 */
final class FormulaTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../../Fixtures/Calculation/';

    #[DataProvider('examples')]
    public function testItWorksOutTheExamplesTheBrowserKnowsToo(string $formula, ?float $result): void
    {
        self::assertSame($result, self::settings($formula)->result([
            'step' => self::fixture('examples')['answers'],
        ]));
    }

    /**
     * @return iterable<string, array{string, float|null}>
     */
    public static function examples(): iterable
    {
        foreach (self::fixture('examples')['examples'] as $example) {
            yield $example['formula'] => [$example['formula'], $example['result'] === null ? null : (float) $example['result']];
        }
    }

    public function testATextThatIsNoSumHasNoResult(): void
    {
        foreach (self::fixture('examples')['unreadable'] as $text) {
            self::assertNull(Formula::of($text), $text);
        }
        self::assertNull(Formula::of(str_repeat('1+', 400) . '1'), 'Longer than a sum needs to be.');
    }

    public function testTheBrowserGetsTheStepsAsTheyAreNow(): void
    {
        $steps = array_map(static fn (array $example): array => Formula::of($example['formula'])?->toArray() ?? [], self::fixture('examples')['examples']);
        $json = json_encode($steps, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR) . "\n";
        if (getenv('UPDATE_SNAPSHOTS') !== false) {
            file_put_contents(self::FIXTURES . 'steps.json', $json);
        }

        self::assertStringEqualsFile(self::FIXTURES . 'steps.json', $json);
    }

    public function testARowComesFirstAndAGroupAddsUp(): void
    {
        $answers = [
            'step' => [
                'width' => 100,
                'extras' => ['5', '7.5'],
                'agreed' => true,
                'rooms' => [
                    [
                        'width' => 2,
                    ], [
                        'width' => 3,
                    ],
                ],
            ],
        ];

        self::assertSame(5.0, self::settings('{rooms.width}')->result($answers));
        self::assertSame(2.0, self::settings('{rooms}')->result($answers));
        self::assertSame(13.5, self::settings('{extras} + {agreed}')->result($answers));
        self::assertSame(8.0, self::settings('{width} * 2')->result([
            ...$answers,
            ConditionFieldReference::CURRENT_ROW => [
                'width' => 4,
            ],
        ]));
    }

    public function testTheResultReadsInTheLanguageWithItsUnit(): void
    {
        self::assertSame('1.234,5 m²', self::settings('1', 'm²')->text(1234.5, 'nl'));
        self::assertSame('1,234.5', self::settings('1')->text(1234.5, 'en'));
    }

    private static function settings(string $formula, string $unit = ''): CalculationSettings
    {
        return CalculationSettings::of([
            'formula' => $formula,
            'unit' => $unit,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(self::FIXTURES . $name . '.json'), true, flags: \JSON_THROW_ON_ERROR);
    }
}
