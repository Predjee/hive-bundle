<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Slices are to be packages of their own, and those know only the `@api` types of the others. What they still use of
 * each other's insides may only become less.
 */
final class BlockBoundariesTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private const string FIXTURE = self::ROOT . '/tests/Fixtures/block-boundaries.json';

    /**
     * Shared, on which every slice builds, is in none.
     */
    private const array SLICES = [
        'Forms' => ['Form', 'Submission', 'Upload', 'Notification', 'Processing'],
        'Commerce' => ['Pricing', 'Discount', 'Tax', 'Payment', 'Ordering', 'Invoicing'],
        'Catalog' => ['Catalog'],
        'Shop' => ['Shop'],
        'Picking' => ['Picking'],
        'Crm' => ['Crm'],
        'Account' => ['Account'],
    ];

    public function testASliceUsesNoMoreInternalsOfTheOthers(): void
    {
        $used = array_map(self::internalsUsedBy(...), self::SLICES);
        if (getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents(self::FIXTURE, json_encode($used, \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR) . "\n");
        }

        self::assertSame(json_decode((string) file_get_contents(self::FIXTURE), true, flags: \JSON_THROW_ON_ERROR), $used, 'Use an @api type, or give the other slice a port. One less? Run with UPDATE_SNAPSHOTS=1.');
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
