<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Submission\Application\Admin\Results;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Submission\Application\Admin\Results\QuestionTally;

final class QuestionTallyTest extends TestCase
{
    public function testEveryOptionGetsABarAndWhatIsGoneKeepsItsValue(): void
    {
        $tally = $this->tally('day', ['day', 'gone'], '', null, []);

        self::assertSame(2, $tally->answered());
        self::assertSame([[
            'label' => 'Night',
            'count' => 0,
        ], [
            'label' => 'Day',
            'count' => 2,
        ], [
            'label' => 'gone',
            'count' => 1,
        ]], $tally->bars($this->options([
            'night' => 'Night',
            'day' => 'Day',
        ])));
        self::assertNull($tally->numbers());
    }

    public function testALongListShowsWhatIsChosenMost(): void
    {
        $options = array_combine(array_map(static fn (int $number): string => 'c' . $number, range(1, 30)), range(1, 30));

        self::assertSame(['7', '3'], array_column($this->tally('c3', 'c7', 'c7')->bars($this->options(array_map(strval(...), $options))), 'label'));
    }

    public function testNumbersAreAveragedAndAScaleGetsItsScore(): void
    {
        $tally = $this->tally(10, 9, 7, 2);

        self::assertSame([
            'average' => 7.0,
            'lowest' => 2.0,
            'highest' => 10.0,
        ], $tally->numbers());
        self::assertSame(25, $tally->recommendation());
        self::assertNull($this->tally()->recommendation());
    }

    public function testYesAndNoAreCountedHoweverTheyAreStored(): void
    {
        self::assertSame([2, 1], array_column($this->tally(true, '1', false)->bars($this->options([
            '1' => 'Yes',
            '0' => 'No',
        ])), 'count'));
    }

    public function testOnlyTheNewestTextsAreKept(): void
    {
        $tally = new QuestionTally(false, true);
        foreach (range(1, 9) as $number) {
            $tally->add('Text ' . $number);
        }

        self::assertSame(9, $tally->answered());
        self::assertSame('Text 1', $tally->texts()[0]);
        self::assertCount(5, $tally->texts());
    }

    private function tally(mixed ...$answers): QuestionTally
    {
        $tally = new QuestionTally(true, false);
        foreach ($answers as $answer) {
            $tally->add($answer);
        }

        return $tally;
    }

    /**
     * @param array<array-key, string> $options
     *
     * @return list<array{value: string, label: string}>
     */
    private function options(array $options): array
    {
        return array_map(static fn (int|string $value, string $label): array => [
            'value' => (string) $value,
            'label' => $label,
        ], array_keys($options), $options);
    }
}
