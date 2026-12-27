<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Form;

use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;
use Yiggle\Hive\Form\Application\Admin\Settings\SettingsSummary;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * The bundle's admin translations as ICU messages.
 */
final class SummarySentences
{
    private static ?Translator $translator = null;

    public static function render(?SettingsSummary $summary, string $locale): string
    {
        if ($summary === null) {
            return '';
        }

        return self::translator()->trans($summary->key, $summary->parameters, 'admin', $locale);
    }

    private static function translator(): Translator
    {
        if (self::$translator === null) {
            self::$translator = new Translator('en');
            self::$translator->addLoader('yaml', new YamlFileLoader());
            foreach (['en', 'nl'] as $locale) {
                foreach (Packages::translations('admin', $locale) as $file) {
                    self::$translator->addResource('yaml', $file, $locale, 'admin+intl-icu');
                }
            }
        }

        return self::$translator;
    }
}
