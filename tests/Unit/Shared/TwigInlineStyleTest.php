<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Styles live in a stylesheet. A document that must be one file, as the invoice for dompdf, embeds its stylesheet from
 * a `.css.twig` file of its own. A mail needs styles inline, so there a `style` attribute may only print a value
 * prepared from the brand, never hand-written CSS. The allowlist counts what was there when the rule became hard; a
 * count only goes down.
 */
final class TwigInlineStyleTest extends TestCase
{
    private const string STYLE_ELEMENT = '/<style\b(?![^>]*>\s*\{\{\s*include\(\s*\'[^\']+\.css\.twig\'\s*\)\s*\}\}\s*<\/style>)/i';

    private const string HAND_WRITTEN_STYLE = '/\sstyle\s*=\s*"(?!\s*\{\{[^}]*\}\}\s*")/i';

    private const array ALLOWLIST = [
        'notification/mail/admin_digest.html.twig' => [
            'styleAttributes' => 17,
        ],
        'notification/mail/form_mail.html.twig' => [
            'styleAttributes' => 62,
        ],
    ];

    public function testNoTemplateWritesCssBeyondTheAllowlist(): void
    {
        $found = [];
        foreach (new Finder()->files()->in(\dirname(__DIR__, 3) . '/templates')->name('*.twig')->sortByName() as $template) {
            $styles = self::inlineStyles($template->getContents());
            if ($styles !== []) {
                $found[str_replace('\\', '/', $template->getRelativePathname())] = $styles;
            }
        }

        self::assertSame(
            self::ALLOWLIST,
            $found,
            'Move the CSS into a stylesheet, or for a mail into a value prepared from the brand. When a count went down, lower it here.',
        );
    }

    /**
     * @param array<string, int> $expected
     */
    #[DataProvider('templates')]
    public function testFindsHandWrittenCss(string $template, array $expected): void
    {
        self::assertSame($expected, self::inlineStyles($template));
    }

    /**
     * @return iterable<string, array{string, array<string, int>}>
     */
    public static function templates(): iterable
    {
        yield 'a style element' => ['<style>p { margin: 0; }</style>', [
            'styleElements' => 1,
        ]];
        yield 'a hand-written attribute' => ['<p style="margin:0;">x</p>', [
            'styleAttributes' => 1,
        ]];
        yield 'CSS around a value' => ['<p style="color:{{ brand.text }};">x</p>', [
            'styleAttributes' => 1,
        ]];
        yield 'a prepared value' => ['<p style="{{ s.paragraph }}">x</p>', []];
        yield 'an embedded stylesheet file' => ["<style>{{ include('@YiggleHive/invoicing/invoice.css.twig') }}</style>", []];
        yield 'an element around more than a stylesheet file' => ["<style>{{ include('a.css.twig') }} p { margin: 0; }</style>", [
            'styleElements' => 1,
        ]];
        yield 'a class' => ['<p class="hive-note">x</p>', []];
    }

    /**
     * @return array<string, int>
     */
    private static function inlineStyles(string $template): array
    {
        return array_filter([
            'styleAttributes' => (int) preg_match_all(self::HAND_WRITTEN_STYLE, $template),
            'styleElements' => (int) preg_match_all(self::STYLE_ELEMENT, $template),
        ]);
    }
}
