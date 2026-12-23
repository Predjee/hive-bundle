<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Tests\Support\Catalog\CatalogSetup;

final class ProductTypeTest extends TestCase
{
    public function testEveryProductTypeStartsWithTheRequiredSharedName(): void
    {
        $name = $this->type()->getAttributes()[0];

        self::assertTrue($name->getAttribute()->isName());
        self::assertTrue($name->isRequired());
        self::assertSame(AttributeMode::Shared, $name->getMode());
    }

    public function testTheNameCannotBeRemovedOrMadeOptional(): void
    {
        $type = $this->type();
        $name = $type->getAttributes()[0]->getAttribute();

        $this->assertRefused(static fn () => $type->exclude($name), 'name_is_fixed');
        $this->assertRefused(static fn () => $type->include($name, AttributeMode::Shared, false), 'name_is_fixed');
        $this->assertRefused(static fn () => $type->include($name, AttributeMode::PerVariant, true), 'name_is_fixed');
    }

    public function testVariantsVaryInPerVariantPropertiesOnly(): void
    {
        $type = $this->type();
        $colour = CatalogSetup::attribute('colour');
        $type->include($colour, AttributeMode::Shared, false);

        $this->assertRefused(static fn () => $type->varyIn([$colour]), 'axis_must_be_per_variant');

        $type->include($colour, AttributeMode::PerVariant, false);
        $type->varyIn([$colour]);
        self::assertTrue($type->hasVariants());
        $this->assertRefused(static fn () => $type->include($colour, AttributeMode::Overridable, false), 'axis_must_be_per_variant');
    }

    public function testAtMostThreeAxes(): void
    {
        $type = $this->type();
        $axes = [];
        foreach (['colour', 'size', 'material', 'fit'] as $code) {
            $axes[] = $attribute = CatalogSetup::attribute($code);
            $type->include($attribute, AttributeMode::PerVariant, true);
        }

        $this->assertRefused(static fn () => $type->varyIn($axes), 'too_many_axes');
        $type->varyIn(\array_slice($axes, 0, 3));
        self::assertCount(3, $type->getAxes());
    }

    public function testAnAxisMustBelongToTheType(): void
    {
        $this->assertRefused(fn () => $this->type()->varyIn([CatalogSetup::attribute('colour')]), 'axis_not_in_type');
    }

    public function testRemovingAnAxisRenumbersTheOthers(): void
    {
        $type = $this->type();
        $colour = CatalogSetup::attribute('colour');
        $size = CatalogSetup::attribute('size');
        $type->include($colour, AttributeMode::PerVariant, true);
        $type->include($size, AttributeMode::PerVariant, true);
        $type->varyIn([$colour, $size]);

        $type->exclude($colour);

        self::assertSame([[$size, 0]], array_map(static fn (ProductTypeAttribute $axis): array => [$axis->getAttribute(), $axis->getAxisPosition()], $type->getAxes()));
    }

    public function testTheNameStaysFirstWhateverTheOrder(): void
    {
        $type = $this->type();
        $colour = CatalogSetup::attribute('colour');
        $size = CatalogSetup::attribute('size');
        $type->include($colour, AttributeMode::Shared, false);
        $type->include($size, AttributeMode::Shared, false);

        $type->order([$size->getId(), $colour->getId()]);

        self::assertSame(['name', 'size', 'colour'], array_map(static fn (ProductTypeAttribute $link): string => $link->getAttribute()->getCode()->value, $type->getAttributes()));
    }

    private function type(): ProductType
    {
        return ProductType::define(Code::of('t_shirt'), Labels::of([
            'en' => 'T-shirt',
        ]), CatalogSetup::name());
    }

    private function assertRefused(\Closure $change, string $reason): void
    {
        try {
            $change();
            self::fail('The change was accepted.');
        } catch (CatalogRuleViolation $violation) {
            self::assertSame('yiggle_hive.catalog.error.' . $reason, $violation->getMessage());
        }
    }
}
