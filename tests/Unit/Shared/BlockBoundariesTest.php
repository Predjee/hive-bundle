<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\PHPStan\Slices;

/**
 * Slices are to be packages of their own, and those know only the `@api` types of the others.
 */
final class BlockBoundariesTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    /**
     * What a method or a constructor of another slice may do, PHPStan checks with `SliceBoundary`.
     */
    public function testASliceUsesNoInternalsOfTheOthers(): void
    {
        self::assertSame([], array_filter(array_map(self::internalsUsedBy(...), Slices::CONTEXTS)), 'Use an @api type, or give the other slice a port.');
    }

    /**
     * @param list<string> $contexts
     *
     * @return list<class-string>
     */
    private static function internalsUsedBy(array $contexts): array
    {
        $internals = [];
        foreach (new Finder()->files()->in(array_map(static fn (string $context): string => self::ROOT . '/src/' . $context, $contexts))->name('*.php') as $file) {
            preg_match_all('/^use (Yiggle\\\\Hive\\\\(\w+)\\\\[\w\\\\]+)/m', $file->getContents(), $uses, \PREG_SET_ORDER);
            foreach ($uses as [, $class, $other]) {
                if (! \in_array($other, [...$contexts, 'Shared', 'Slice'], true) && self::isInternal($class)) {
                    $internals[$class] = $class;
                }
            }
        }
        sort($internals);

        return $internals;
    }

    /**
     * @phpstan-assert-if-true class-string $class
     */
    private static function isInternal(string $class): bool
    {
        return (class_exists($class) || interface_exists($class)) && ! str_contains((string) new \ReflectionClass($class)->getDocComment(), '@api');
    }
}
