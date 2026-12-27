<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

final class CodeTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalid(): iterable
    {
        yield 'uppercase' => ['Colour'];
        yield 'starts with a digit' => ['1size'];
        yield 'space' => ['main colour'];
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('a', 61)];
    }

    #[DataProvider('invalid')]
    public function testACodeIsLowercaseLettersDigitsAndUnderscores(string $code): void
    {
        $this->expectException(CatalogRuleViolation::class);

        Code::of($code);
    }

    public function testACodeIsMadeFromALabel(): void
    {
        self::assertSame('colour_main', Code::fromLabel('Colour (main)')->value);
        self::assertSame('maat_u_e', Code::fromLabel('Maat ü/é')->value);
        self::assertSame('property', Code::fromLabel('123')->value);
    }

    public function testANewThingTakesTheEnteredCodeOrOneFromItsLabelThatIsFree(): void
    {
        $labels = Labels::of([
            'en' => 'Colour',
        ]);
        $taken = static fn (string $code): bool => \in_array($code, ['colour', 'colour_2'], true);

        self::assertSame('shade', Code::chosen(' shade ', $labels, $taken)->value);
        self::assertSame('colour_3', Code::chosen(null, $labels, $taken)->value);
        self::assertSame('colour_3', Code::chosen('', $labels, $taken)->value);
    }

    public function testAnEnteredCodeThatIsTakenIsRefusedAtTheCodeField(): void
    {
        try {
            Code::chosen('colour', Labels::of([
                'en' => 'Colour',
            ]), static fn (string $code): bool => $code === 'colour');
            self::fail('A taken code was accepted.');
        } catch (CatalogRuleViolation $violation) {
            self::assertSame('code', $violation->property);
            self::assertSame('yiggle_hive.catalog.error.code_taken', $violation->getMessage());
        }
    }

    public function testAChoiceKeepsTheDigitsItStartsWith(): void
    {
        $code = static fn (string $label, string ...$taken): string => Code::chosenForChoice(null, Labels::of([
            'en' => $label,
        ]), static fn (string $code): bool => \in_array($code, $taken, true))->value;

        self::assertSame(['38', '250_g', '2_5_kg', '50', 'choice'], [$code('38'), $code('250 g'), $code('2,5 kg'), $code('€50'), $code('★')]);
        self::assertSame('38_2', $code('38', '38'));
        self::assertSame('42', Code::ofChoice('42')->value);
        $this->expectException(CatalogRuleViolation::class);
        Code::ofChoice('XL size');
    }
}
