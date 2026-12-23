<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Catalog;

use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * Properties and tabs as tests need them.
 */
final class CatalogSetup
{
    private static ?AttributeGroup $general = null;

    public static function general(): AttributeGroup
    {
        return self::$general ??= AttributeGroup::create(Code::of(AttributeGroup::GENERAL), Labels::of([
            'en' => 'General',
        ]));
    }

    public static function name(): Attribute
    {
        return self::attribute(Attribute::NAME, 'text', true);
    }

    public static function attribute(string $code, string $type = 'choice', bool $translatable = false): Attribute
    {
        return Attribute::define(Code::of($code), $type, self::general(), Labels::of([
            'en' => ucfirst($code),
        ]), AttributeSettings::none(), $translatable);
    }
}
