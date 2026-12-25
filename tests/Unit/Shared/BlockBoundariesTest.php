<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * The blocks a site can replace use the rest through `@api` types; what they still use of its insides may only become
 * less.
 */
final class BlockBoundariesTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    private const string FIXTURE = self::ROOT . '/tests/Fixtures/block-boundaries.json';

    /**
     * What every context builds on.
     */
    private const string SHARED = 'Shared';

    public function testABlockUsesNoMoreInternalsOfOtherContexts(): void
    {
        $used = [
            'Catalog' => self::internalsUsedBy('Catalog'),
            'Shop' => self::internalsUsedBy('Shop'),
        ];
        if (getenv('UPDATE_SNAPSHOTS') === '1') {
            file_put_contents(self::FIXTURE, json_encode($used, \JSON_PRETTY_PRINT | \JSON_THROW_ON_ERROR) . "\n");
        }

        self::assertSame(json_decode((string) file_get_contents(self::FIXTURE), true, flags: \JSON_THROW_ON_ERROR), $used, 'Use an @api type, or give the other context a port. One less? Run with UPDATE_SNAPSHOTS=1.');
    }

    /**
     * @return list<class-string>
     */
    private static function internalsUsedBy(string $context): array
    {
        $internals = [];
        foreach (new Finder()->files()->in(self::ROOT . '/src/' . $context)->name('*.php') as $file) {
            preg_match_all('/^use (Yiggle\\\\Hive\\\\(\w+)\\\\[\w\\\\]+)/m', $file->getContents(), $uses, \PREG_SET_ORDER);
            foreach ($uses as [, $class, $other]) {
                if ($other !== $context && $other !== self::SHARED && self::isInternal($class)) {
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
