<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Slice\Slice;
use Yiggle\Hive\Slice\Slices;
use Yiggle\Hive\Tests\Support\Modules\Modules;

/**
 * A slice can become a package of its own: what it uses is in itself, in what it needs, or asked for only when it is there.
 */
final class SlicesTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    /**
     * What a slice shows more of when the other is there; every use of it has to survive without.
     */
    private const array SUGGESTED = [
        'picking' => ['catalog', 'shop'],
        'warehouse' => ['commerce', 'shop', 'picking'],
        'tickets' => ['commerce', 'catalog', 'shop'],
        'crm' => ['commerce', 'shop'],
        'account' => ['commerce', 'shop'],
    ];

    /**
     * @return iterable<string, array{list<string>, list<string>}> what is installed, and the templates it brings
     */
    public static function installations(): iterable
    {
        yield 'nothing but the core' => [[], ['shared']];
        yield 'a catalogue to look at' => [['catalog'], ['shared', 'catalog']];
        yield 'forms' => [['forms'], ['shared', 'submission', 'notification']];
        yield 'forms and a catalogue' => [['forms', 'catalog'], ['shared', 'submission', 'notification', 'catalog']];
        yield 'forms that take payments' => [['forms', 'commerce'], ['shared', 'submission', 'notification', 'pricing', 'payment', 'invoicing']];
        yield 'forms and contacts' => [['forms', 'crm'], ['shared', 'submission', 'notification', 'crm']];
        yield 'forms and tickets' => [['forms', 'tickets'], ['shared', 'submission', 'notification', 'ticket']];
        yield 'forms and an account' => [['forms', 'crm', 'account'], ['shared', 'submission', 'notification', 'crm', 'account']];
        yield 'a shop' => [['forms', 'commerce', 'catalog', 'shop'], ['shared', 'submission', 'notification', 'pricing', 'payment', 'invoicing', 'catalog', 'shop', 'returns']];
        yield 'a shop with a warehouse' => [['forms', 'commerce', 'catalog', 'shop', 'picking'], ['shared', 'submission', 'notification', 'pricing', 'payment', 'invoicing', 'catalog', 'shop', 'returns', 'picking']];
        yield 'order picking for another shop' => [['picking'], ['shared', 'picking']];
        yield 'order picking with our catalogue' => [['catalog', 'picking'], ['shared', 'catalog', 'picking']];
        yield 'a warehouse' => [['catalog', 'warehouse'], ['shared', 'catalog', 'warehouse']];
        yield 'order picking in a warehouse' => [['catalog', 'picking', 'warehouse'], ['shared', 'catalog', 'picking', 'warehouse']];
        yield 'a shop that sells tickets' => [['forms', 'commerce', 'catalog', 'shop', 'tickets'], ['shared', 'submission', 'notification', 'pricing', 'payment', 'invoicing', 'catalog', 'shop', 'returns', 'ticket']];
        yield 'a shop with contacts' => [['forms', 'commerce', 'catalog', 'shop', 'crm'], ['shared', 'submission', 'notification', 'pricing', 'payment', 'invoicing', 'catalog', 'shop', 'returns', 'crm']];
        yield 'everything' => [['forms', 'commerce', 'catalog', 'shop', 'picking', 'warehouse', 'tickets', 'crm', 'account'], ['shared', 'submission', 'notification', 'pricing', 'payment', 'invoicing', 'catalog', 'shop', 'returns', 'picking', 'warehouse', 'ticket', 'crm', 'account']];
    }

    /**
     * @param list<string> $slices
     * @param list<string> $templates
     */
    #[DataProvider('installations')]
    public function testASiteWorksWithoutTheCodeOfWhatItDoesNotHave(array $slices, array $templates): void
    {
        self::assertEqualsCanonicalizing(['core', ...$slices], self::boot($slices, $templates));
    }

    /**
     * @param list<string> $slices
     * @param list<string> $templates
     */
    #[DataProvider('installations')]
    public function testASiteWorksWithTheOthersSwitchedOff(array $slices, array $templates): void
    {
        self::assertEqualsCanonicalizing(['core', ...$slices], self::boot($slices, $templates, 'off'));
    }

    public function testASliceNamesOnlyWhatItNeeds(): void
    {
        $slices = Slices::installed();
        $owner = [];
        foreach ($slices as $key => $slice) {
            foreach ($slice->contexts() as $context) {
                $owner[$context] = $key;
            }
        }
        self::assertSame([], array_diff(array_map(lcfirst(...), self::directories('src')), array_keys($owner), ['slice']), 'A context belongs to no slice.');

        $wrong = [];
        foreach (self::sources() as $file => $text) {
            $from = $owner[self::contextOf($file)] ?? null;
            if ($from === null) {
                continue;
            }
            // A template or a module names what has to be there; only PHP can ask whether it is.
            $allowed = [$from, 'core', ...self::needsOf($slices, $from), ...str_ends_with($file, '.php') ? self::SUGGESTED[$from] ?? [] : []];
            foreach (self::namedIn($text) as $context => $name) {
                if (isset($owner[$context]) && ! \in_array($owner[$context], $allowed, true)) {
                    $wrong[] = $file . ' names ' . $name;
                }
            }
        }

        self::assertSame([], $wrong, 'Add it from the other slice, through an interface this one offers.');
    }

    public function testOnlyTheBundleLooksWhetherASliceIsOn(): void
    {
        $readers = [];
        foreach (self::sources() as $file => $text) {
            if (preg_match("/\\['(?:forms|commerce|catalog|shop|picking|warehouse|tickets|crm|account)'\\]\\['enabled'\\]|yiggle_hive\\.(?:forms|commerce|catalog|shop|picking|warehouse|tickets|crm|account)\\.enabled['%]/", $text) === 1) {
                $readers[] = $file;
            }
        }

        self::assertSame([], $readers, 'A slice that is off is not loaded, so nobody has to ask; let the slice add what only shows with it.');
    }

    /**
     * @param list<string> $slices
     * @param list<string> $templates
     */
    private static function boot(array $slices, array $templates, string $others = 'absent'): mixed
    {
        exec(implode(' ', array_map(escapeshellarg(...), [\PHP_BINARY, self::ROOT . '/tests/Support/Slice/boot.php', implode(',', $slices), implode(',', $templates), $others])) . ' 2>&1', $output, $code);
        self::assertSame(0, $code, implode("\n", $output));

        return json_decode((string) end($output), true);
    }

    /**
     * @param array<string, Slice> $slices
     *
     * @return list<string> also what those need
     */
    private static function needsOf(array $slices, string $key): array
    {
        $needs = $slices[$key]->needs();

        return [...$needs, ...array_merge(...array_map(static fn (string $needed): array => self::needsOf($slices, $needed), $needs))];
    }

    /**
     * Classes, templates, parameters and modules of the admin.
     *
     * @return array<string, string> what was found by context
     */
    private static function namedIn(string $text): array
    {
        $named = [];
        foreach (['/Yiggle\\\\Hive\\\\([A-Z]\w+)\\\\\w+/', '/@YiggleHive\/(\w+)\/[\w.\/]*/', '/from \'(?:\.\.\/)+(\w+)\/[\w.\/]*\'/', '/yiggle_hive\.(catalog|shop|picking|warehouse|tickets|crm|account)\.\w+/', '/yiggle_hive\.commerce\.(payment|invoice)/'] as $pattern) {
            preg_match_all($pattern, $text, $matches, \PREG_SET_ORDER);
            foreach ($matches as $match) {
                $named[lcfirst($match[1])] = $match[0];
            }
        }

        return $named;
    }

    /**
     * @return iterable<string, string> contents by path
     */
    private static function sources(): iterable
    {
        foreach (Finder::create()->files()->in(Modules::in('src', 'templates', 'assets/admin', 'config/services', 'config/prepend'))->name(['*.php', '*.twig', '*.js']) as $file) {
            yield Modules::relative((string) $file->getRealPath()) => $file->getContents();
        }
    }

    private static function contextOf(string $file): string
    {
        return preg_match('~^(?:src|templates|assets/admin|config/services|config/prepend)/(\w+)~', $file, $match) === 1 ? lcfirst($match[1]) : '';
    }

    /**
     * @return list<string>
     */
    private static function directories(string $path): array
    {
        return array_values(array_map(static fn (\SplFileInfo $directory): string => $directory->getFilename(), iterator_to_array(Finder::create()->directories()->depth(0)->in(Modules::in($path)), false)));
    }
}
