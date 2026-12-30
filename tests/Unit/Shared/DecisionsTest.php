<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Mate\Decision;
use Yiggle\Hive\Mate\Decisions;
use Yiggle\Hive\Mate\NamesInCode;

/**
 * A decision that names what is gone, or says nothing about what guards it, tells a reader something that is not true.
 */
final class DecisionsTest extends TestCase
{
    private static ?Decisions $decisions = null;

    /**
     * @return iterable<string, array{Decision}>
     */
    public static function decisions(): iterable
    {
        foreach (self::all()->all() as $number => $decision) {
            yield $number . ' ' . $decision->title() => [$decision];
        }
    }

    #[DataProvider('decisions')]
    public function testItSaysWhatIsThere(Decision $decision): void
    {
        self::assertSame([], self::all()->problemsOf($decision), $decision->file);
    }

    public function testTheIndexHasThemAllInOrder(): void
    {
        self::assertSame([], self::all()->problemsOfTheIndex());
    }

    private static function all(): Decisions
    {
        $root = \dirname(__DIR__, 3);

        return self::$decisions ??= new Decisions($root . '/docs/adr', new NamesInCode($root));
    }
}
