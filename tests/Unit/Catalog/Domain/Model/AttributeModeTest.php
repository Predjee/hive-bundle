<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\ProductLevel;

final class AttributeModeTest extends TestCase
{
    /**
     * @return iterable<string, array{AttributeMode, ProductLevel, bool}>
     */
    public static function levels(): iterable
    {
        yield 'shared on a product' => [AttributeMode::Shared, ProductLevel::Product, true];
        yield 'shared on a product with variants' => [AttributeMode::Shared, ProductLevel::ProductWithVariants, true];
        yield 'shared never on a variant' => [AttributeMode::Shared, ProductLevel::Variant, false];
        yield 'per variant on a product without variants' => [AttributeMode::PerVariant, ProductLevel::Product, true];
        yield 'per variant never on a product with variants' => [AttributeMode::PerVariant, ProductLevel::ProductWithVariants, false];
        yield 'per variant on a variant' => [AttributeMode::PerVariant, ProductLevel::Variant, true];
        yield 'overridable as the default' => [AttributeMode::Overridable, ProductLevel::ProductWithVariants, true];
        yield 'overridable on a variant' => [AttributeMode::Overridable, ProductLevel::Variant, true];
    }

    #[DataProvider('levels')]
    public function testTheModeDecidesWhereAValueIsSet(AttributeMode $mode, ProductLevel $level, bool $expected): void
    {
        self::assertSame($expected, $mode->isSetOn($level));
    }

    public function testOnlyOverridableInherits(): void
    {
        self::assertSame([AttributeMode::Overridable], array_values(array_filter(AttributeMode::cases(), static fn (AttributeMode $mode): bool => $mode->inherits())));
    }
}
