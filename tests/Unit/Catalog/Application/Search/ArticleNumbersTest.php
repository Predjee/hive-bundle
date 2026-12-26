<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application\Search;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\Search\ArticleNumbers;

final class ArticleNumbersTest extends TestCase
{
    /**
     * @param list<string> $spellings
     */
    #[DataProvider('texts')]
    public function testANumberIsFoundWithAndWithoutItsSpaces(string $text, array $spellings): void
    {
        self::assertSame($spellings, ArticleNumbers::spellings($text));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function texts(): iterable
    {
        yield 'spaces' => ['04E 115 561 H', ['04E 115 561 H', '04E115561H']];
        yield 'dashes and dots' => ['BP-1234.5', ['BP-1234.5', 'BP12345']];
        yield 'several' => ['1K0 698 451, 8J0-698-451', ['1K0 698 451, 8J0-698-451', '1K0698451', '8J0698451']];
        yield 'already one' => ['04E115561H', ['04E115561H']];
        yield 'no number' => ['Brake pads', ['Brake pads']];
        yield 'a sentence' => [$text = 'Fits every car built between 2012 and 2019 with 15 inch wheels', [$text]];
        yield 'nothing' => ['', ['']];
    }
}
