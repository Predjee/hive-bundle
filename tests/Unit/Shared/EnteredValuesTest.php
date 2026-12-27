<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * What people enter goes through one place, so nonsense never becomes an error page.
 */
final class EnteredValuesTest extends TestCase
{
    /**
     * Counts from a database are numbers already.
     */
    private const array FROM_THE_DATABASE = ['DoctrineProductListQuery.php', 'AdminFormReindexProvider.php', 'AdminInvoiceReindexProvider.php'];

    #[DataProvider('numbers')]
    public function testAWholeNumber(mixed $entered, ?int $expected): void
    {
        self::assertSame($expected, WholeNumber::of($entered));
    }

    /**
     * @return iterable<array{mixed, int|null}>
     */
    public static function numbers(): iterable
    {
        yield ['12', 12];
        yield [' 12.9', 12];
        yield ['-3.5', -3];
        yield [1e30, null];
        yield ['99999999999999999999', null];
        yield [\INF, null];
        yield [\NAN, null];
        yield ['1,5', null];
        yield [[], null];
        yield [null, null];
        yield [true, null];
    }

    public function testNobodyCastsWhatWasEnteredByHand(): void
    {
        $found = [];
        foreach (Finder::create()->files()->in(__DIR__ . '/../../../src')->name('*.php')->notName([...self::FROM_THE_DATABASE, 'WholeNumber.php']) as $file) {
            foreach (explode("\n", $file->getContents()) as $number => $line) {
                if (preg_match('/is_numeric\(.*\(int\) (?:round\()?\(?(?:float\) )?\$/', $line) === 1) {
                    $found[] = $file->getRelativePathname() . ':' . ($number + 1);
                }
            }
        }

        self::assertSame([], $found, 'Use WholeNumber: a cast warns when the number does not fit.');
    }

    public function testAmountsFitInEveryCurrency(): void
    {
        $found = [];
        foreach (Finder::create()->files()->in([__DIR__ . '/../../../src', __DIR__ . '/../../../migrations/commerce', __DIR__ . '/../../../migrations/shop'])->name('*.php') as $file) {
            if (preg_match('/_(?:cents|minor)\'(?:, type: | => \[\s*)(?:Types::INTEGER|\'integer\')/', $file->getContents()) === 1) {
                $found[] = $file->getRelativePathname();
            }
        }

        self::assertSame([], $found, 'An integer ends at 21 million; amounts are BIGINT.');
        self::assertSame(250_000_000_00, Currency::of('EUR')->toMinor('250000000,00'));
        self::assertSame(0, Currency::of('EUR')->toMinor('9' . str_repeat('9', 30)));
        self::assertSame(0, Currency::of('EUR')->toMinor(1e30));
    }

    public function testSpacesAreNoAnswer(): void
    {
        $found = [];
        foreach (Finder::create()->files()->in(__DIR__ . '/../../../src')->name('*Input.php') as $file) {
            if (preg_match('/Assert\\\\NotBlank(?!\([^\n]*normalizer: \'trim\')/', $file->getContents()) === 1) {
                $found[] = $file->getRelativePathname();
            }
        }

        self::assertSame([], $found, "Add normalizer: 'trim'.");
    }
}
