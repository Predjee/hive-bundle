<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;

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
}
