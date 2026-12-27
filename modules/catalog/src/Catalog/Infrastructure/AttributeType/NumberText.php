<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;

/**
 * A number as a visitor in the locale reads it: `1.234,5 kg` in Dutch.
 *
 * @internal
 */
final class NumberText
{
    /**
     * The setting that leaves out the thousands separator, as a year is 2019 and not 2,019.
     */
    public const string PLAIN = 'plain';

    private function __construct()
    {
    }

    public static function in(PresentationContext $context, int $scaled, int $scale, bool $withSuffix = true): string
    {
        $text = $context->settings->bool(self::PLAIN) && $scale === 0 ? (string) $scaled : self::of($scaled, $scale, $context->locale);
        $suffix = $withSuffix ? (string) $context->settings->string('suffix') : '';

        return $suffix === '' ? $text : $text . ' ' . $suffix;
    }

    /**
     * @return array<string, mixed>
     */
    public static function plainProperty(): array
    {
        return SettingsProperties::toggle(self::PLAIN, 'yiggle_hive.catalog.setting.plain', 'yiggle_hive.catalog.setting.plain_info');
    }

    public static function of(int $scaled, int $scale, string $locale, ?string $suffix = null): string
    {
        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, 0);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $scale);
        $text = (string) $formatter->format((float) Decimal::text($scaled, $scale));

        return $suffix === null || $suffix === '' ? $text : $text . ' ' . $suffix;
    }
}
