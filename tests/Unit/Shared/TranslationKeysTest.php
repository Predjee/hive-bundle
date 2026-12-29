<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Slice\Slices;
use Yiggle\Hive\Tests\Support\Modules\Modules;

final class TranslationKeysTest extends TestCase
{
    private const array CODE = ['src', 'assets', 'config', 'templates'];

    /**
     * Neither the key nor its last part is in the code.
     */
    private const array BUILT_AT_RUNTIME = [
        '/^yiggle_hive\.tickets\.answer\.[a-z_]+_text$/',
        '/^yiggle_hive\.tickets\.form\.summary_[a-z]+$/',
        '/^yiggle_hive\.shop\.mails\.order_[a-z]+_(subject|text)_info$/',
        '/^yiggle_hive\.submission\.timeline\.order_[a-z_]+$/',
        '/^yiggle_hive\.shop\.orders\.notice\.[a-z_]+_any$/',
        '/^yiggle_hive\.shop\.orders\.dialog\.(title|outcome|confirm)_[a-z]+$/',
        '/^yiggle_hive\.shop\.terms\.supply_[a-z_]+$/',
        '/^sulu_activity\./',
        '/^yiggle_hive\.help\.views\./',
        '/^yiggle_hive\.form\.mail_variables\.group_/',
        '/^yiggle_hive\.form\.condition\.send_/',
        '/^yiggle_hive\.form\.condition\.operator\.known_/',
        '/^yiggle_hive\.form\.builder\.problems\.[a-z_]+_in_group$/',
        '/^yiggle_hive\.submission\.export\.format_/',
        '/^yiggle_hive\.submission\.inbox\.filter\.(when|token|handled|handled_choice)_[a-z]+$/',
        '/^yiggle_hive\.submission\.capacity\.[a-z_]+_(title|text)$/',
        '/^yiggle_hive\.commerce\.discount_codes\.kind_[a-z_]+_info$/',
        '/^yiggle_hive\.commerce\.offline_payment\.dialog\.kind_[a-z_]+$/',
        '/^yiggle_hive\.commerce\.invoice_layout\.editor\.(preview|tab|accent_color)_[a-z_]+$/',
        '/^yiggle_hive\.webhook\.card\.when_/',
        '/^yiggle_hive\.catalog\.create\.(new|placeholder)_[a-z]+$/',
        '/^yiggle_hive\.webhook\.card\.outcome\.[a-z_]+_at$/',
    ];

    /**
     * Names in the `yiggle_hive.` namespace that are services, parameters or views, not translations.
     */
    private const array NOT_TRANSLATED = [
        'yiggle_hive.commerce.invoice.search_resource',
        'yiggle_hive.test_mail',
        'yiggle_hive.copy_form',
        'yiggle_hive.form_save_bar',
        'yiggle_hive.form_versions',
    ];

    private static ?string $code = null;

    /**
     * @return iterable<string, array{string}>
     */
    public static function domains(): iterable
    {
        yield 'admin' => ['admin'];
        yield 'yiggle_hive' => ['yiggle_hive'];
    }

    #[DataProvider('domains')]
    public function testEnglishAndDutchHaveTheSameKeys(string $domain): void
    {
        $english = array_keys(self::keys($domain, 'en'));
        $dutch = array_keys(self::keys($domain, 'nl'));

        self::assertSame([], array_values(array_diff($english, $dutch)), 'Missing in Dutch.');
        self::assertSame([], array_values(array_diff($dutch, $english)), 'Missing in English.');
    }

    /**
     * The admin shows a text as it is, so a star around a word shows as a star.
     */
    public function testAdminTextsHoldNoMarkdown(): void
    {
        foreach (['en', 'nl'] as $locale) {
            preg_match_all('/^.*\*\p{L}[^*]*\*.*$/mu', self::texts('admin', $locale), $found);
            self::assertSame([], $found[0], 'Write a name between quotes.');
        }
    }

    #[DataProvider('domains')]
    public function testEveryKeyIsUsed(string $domain): void
    {
        $unused = array_values(array_filter(array_keys(self::keys($domain, 'en')), self::isUnused(...)));

        self::assertSame([], $unused, 'Remove the key from both languages, or add its runtime pattern to BUILT_AT_RUNTIME.');
    }

    /**
     * `trans('…')`, `'…'|trans`, `translate('…')`, and a label key a `match` arm or a choices array gives (`=> '…'`).
     */
    public function testWebsiteTextsCountWithoutIcu(): void
    {
        foreach (['en', 'nl'] as $locale) {
            self::assertStringNotContainsString(', plural,', self::texts('yiggle_hive', $locale), 'The website reads "one|many" with %count%; only the admin reads ICU.');
        }
    }

    public function testEveryKeyTheCodeTranslatesExists(): void
    {
        preg_match_all('/(?:trans\(\s*|translate\(\s*|=>\s*)[\'"`](yiggle_hive\.[a-z0-9_.]*[a-z0-9_])[\'"`]|[\'"](yiggle_hive\.[a-z0-9_.]*[a-z0-9_])[\'"]\s*\|\s*trans\b/', self::code(), $matches);
        $translated = array_diff(array_unique(array_filter([...$matches[1], ...$matches[2]])), self::NOT_TRANSLATED);

        $missing = [];
        foreach (['en', 'nl'] as $locale) {
            $known = [...self::keys('admin', $locale), ...self::keys('yiggle_hive', $locale)];
            foreach ($translated as $key) {
                if (! \array_key_exists($key, $known)) {
                    $missing[] = $locale . ': ' . $key;
                }
            }
        }
        sort($missing);

        self::assertSame([], $missing, 'Add the key to translations, in English and Dutch.');
    }

    /**
     * So a package says everything it has to say without a package it does not require.
     */
    public function testAPackageBringsTheTextsItUses(): void
    {
        $of = [];
        foreach (Slices::installed() as $key => $slice) {
            foreach (['admin', 'yiggle_hive'] as $domain) {
                $file = $slice->path() . '/translations/' . $domain . '.en.yaml';
                foreach (is_file($file) ? array_keys(self::keysIn($file)) : [] as $name) {
                    self::assertArrayNotHasKey($domain . ':' . $name, $of, 'In two modules: ' . $name);
                    $of[$domain . ':' . $name] = $key;
                }
            }
        }
        $elsewhere = [];
        foreach (Slices::installed() as $key => $slice) {
            foreach (self::keysUsedIn($slice->path()) as $name) {
                $owner = $of['admin:' . $name] ?? $of['yiggle_hive:' . $name] ?? $key;
                if (! \in_array($owner, self::withNeeds($key), true)) {
                    $elsewhere[] = $key . ' uses ' . $name . ' of ' . $owner;
                }
            }
        }

        self::assertSame([], $elsewhere, 'Move the text to the package that uses it, or to one that package requires.');
    }

    /**
     * @return list<string>
     */
    private static function keysUsedIn(string $package): array
    {
        $code = '';
        foreach (new Finder()->files()->in(array_values(array_filter([$package . '/src', $package . '/templates', $package . '/config'], is_dir(...))))->name(['*.php', '*.twig']) as $file) {
            $code .= $file->getContents();
        }
        preg_match_all('/[\'"](yiggle_hive\.[a-z0-9_.]*[a-z0-9_])[\'"]/', $code, $found);

        return array_values(array_unique($found[1]));
    }

    /**
     * @return list<string>
     */
    private static function withNeeds(string $slice): array
    {
        $needs = array_map(self::withNeeds(...), Slices::installed()[$slice]->needs());

        return array_values(array_unique(['core', $slice, ...array_merge(...$needs)]));
    }

    /**
     * The admin's other labels: a navigation item's key, a view's title and tab title, and the label argument of the
     * PHP form and list builders, also when written as a prefix constant plus its last part (`self::LABEL . 'name'`).
     */
    public function testEveryAdminLabelExists(): void
    {
        $labels = [];
        foreach (self::adminFiles() as $code) {
            $labels = [...$labels, ...self::labelsIn($code)];
        }
        $labels = array_diff(array_unique($labels), self::NOT_TRANSLATED);
        $missing = array_values(array_filter($labels, static fn (string $key): bool => ! \array_key_exists($key, self::keys('admin', 'en')) || ! \array_key_exists($key, self::keys('admin', 'nl'))));
        sort($missing);

        self::assertSame([], $missing, 'Add the admin label to translations/admin.en.yaml and admin.nl.yaml of the package.');
    }

    /**
     * @return list<string>
     */
    private static function labelsIn(string $code): array
    {
        $key = '(yiggle_hive\.[a-z0-9_.]*[a-z0-9_])';
        $prefixes = [];
        preg_match_all('/const string (\w+) = \'(yiggle_hive\.[a-z0-9_.]*\.)\';/', $code, $constants, \PREG_SET_ORDER);
        foreach ($constants as [, $name, $prefix]) {
            $prefixes[$name] = $prefix;
        }
        $labels = [];
        $patterns = [
            '/const string NAVIGATION\w* = \'' . $key . '\'/',
            '/(?:setTitle|setTabTitle|->title|->help)\(\s*\'' . $key . '\'/',
            "/setOption\\('tabTitle', '" . $key . "'/",
            '/->\w+\(\s*(?:self::\w+\s*\.\s*)?\'[^\']*\',\s*\'' . $key . '\'/',
        ];
        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $code, $found);
            $labels = [...$labels, ...$found[1]];
        }
        preg_match_all('/self::(\w+)\s*\.\s*\'([a-z0-9_]+)\'/', $code, $joined, \PREG_SET_ORDER);
        foreach ($joined as [, $constant, $last]) {
            if (isset($prefixes[$constant])) {
                $labels[] = $prefixes[$constant] . $last;
            }
        }

        return $labels;
    }

    /**
     * @return iterable<string> the code of the PHP files that build the admin
     */
    private static function adminFiles(): iterable
    {
        $finder = new Finder()->files()->in(Modules::in('src'))->name('*.php')->path(['/Sulu\/Admin/', '/Sulu\/Metadata/', '/Application\/Admin/', '/Bulk\/Operation/']);
        foreach ($finder as $file) {
            yield $file->getContents();
        }
    }

    private static function isUnused(string $key): bool
    {
        foreach (self::BUILT_AT_RUNTIME as $pattern) {
            if (preg_match($pattern, $key) === 1) {
                return false;
            }
        }

        $code = self::code();
        if (str_contains($code, $key)) {
            return false;
        }

        // Most keys are written as a shared prefix constant or helper plus their last part.
        $parts = explode('.', $key);

        return preg_match('/\b' . preg_quote(end($parts), '/') . '\b/', $code) !== 1;
    }

    /**
     * @return array<string, mixed>
     */
    private static function keys(string $domain, string $locale): array
    {
        $keys = [];
        foreach (Modules::translations($domain, $locale) as $file) {
            $keys += self::keysIn($file);
        }

        return $keys;
    }

    /**
     * @return array<string, mixed>
     */
    private static function keysIn(string $file): array
    {
        $translations = Yaml::parseFile($file);
        self::assertIsArray($translations);

        return self::flatten($translations);
    }

    private static function texts(string $domain, string $locale): string
    {
        return implode("\n", array_map(static fn (string $file): string => (string) file_get_contents($file), Modules::translations($domain, $locale)));
    }

    /**
     * @param array<mixed> $tree
     *
     * @return array<string, mixed>
     */
    private static function flatten(array $tree, string $prefix = ''): array
    {
        $flat = [];
        foreach ($tree as $name => $value) {
            $key = $prefix . $name;
            if (\is_array($value)) {
                $flat += self::flatten($value, $key . '.');
            } else {
                $flat[$key] = $value;
            }
        }

        return $flat;
    }

    private static function code(): string
    {
        if (self::$code === null) {
            $finder = new Finder()->files()->in(Modules::in(...self::CODE))
                ->name(['*.php', '*.js', '*.twig', '*.xml', '*.yaml'])
                ->exclude('node_modules');
            $code = '';
            foreach ($finder as $file) {
                $code .= $file->getContents() . "\n";
            }
            self::$code = $code;
        }

        return self::$code;
    }
}
