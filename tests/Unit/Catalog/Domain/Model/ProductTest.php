<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Sku;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Tests\Support\Catalog\CatalogSetup;

final class ProductTest extends TestCase
{
    private Attribute $size;

    private Attribute $material;

    private ProductType $type;

    protected function setUp(): void
    {
        $this->size = CatalogSetup::attribute('size');
        foreach (['s', 'm'] as $code) {
            $this->size->offerChoice(Code::of($code), Labels::of([
                'en' => strtoupper($code),
            ]));
        }
        $this->material = CatalogSetup::attribute('material', 'text');
        $this->type = ProductType::define(Code::of('shirt'), Labels::of([
            'en' => 'Shirt',
        ]), CatalogSetup::name());
        $this->type->include($this->size, AttributeMode::PerVariant, true);
        $this->type->include($this->material, AttributeMode::Overridable, false);
        $this->type->varyIn([$this->size]);
    }

    public function testAVariantIsToldApartByItsAxisValues(): void
    {
        $product = $this->product();
        $product->addVariant([$this->choice('s')], new \DateTimeImmutable());

        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.variant_exists'));
        $product->addVariant([$this->choice('s')], new \DateTimeImmutable());
    }

    public function testEveryAxisNeedsAValue(): void
    {
        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.axis_value_required'));

        $this->product()->addVariant([''], new \DateTimeImmutable());
    }

    public function testAnArticleNumberMovesToAnotherVariantWithoutANewRow(): void
    {
        $product = $this->product();
        $small = $product->addVariant([$this->choice('s')], new \DateTimeImmutable());
        $medium = $product->addVariant([$this->choice('m')], new \DateTimeImmutable());
        $small->identify(Sku::of('A'), null);
        $medium->identify(Sku::of('B'), null);
        $product->settleSkus();

        $small->identify(Sku::of('B'), null);
        $medium->identify(Sku::of('A'), null);
        $product->settleSkus();

        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_taken', [
            '{sku}' => 'A',
        ]));
        $medium->identify(Sku::of('B'), null);
        $product->settleSkus();
    }

    public function testAProductWithoutVariantsNeedsAnArticleNumber(): void
    {
        $plain = ProductType::define(Code::of('poster'), Labels::of([
            'en' => 'Poster',
        ]), CatalogSetup::name());

        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_required'));
        Product::create($plain, new \DateTimeImmutable())->identify(null, null);
    }

    public function testAValueIsOnlySetWhereItsModeAllows(): void
    {
        $product = $this->product();
        $small = $product->addVariant([$this->choice('s')], new \DateTimeImmutable());
        $parts = [ValuePart::single(StorageKind::Option)];

        $product->setValue($small, $this->size, ValueKey::ALL_LOCALES, AttributeValue::of(StoredValue::option($this->choice('s'))), $parts, $this->options());

        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.value_not_here'));
        $product->setValue(null, $this->size, ValueKey::ALL_LOCALES, AttributeValue::of(StoredValue::option($this->choice('s'))), $parts, $this->options());
    }

    public function testAChangedValueIsReadBackAndAShorterListDropsTheRest(): void
    {
        $product = $this->product();
        $parts = [ValuePart::single(StorageKind::String)];
        $product->setValue(null, $this->material, ValueKey::ALL_LOCALES, AttributeValue::list([StoredValue::string('Cotton'), StoredValue::string('Linen')]), $parts, $this->options());

        $product->setValue(null, $this->material, ValueKey::ALL_LOCALES, AttributeValue::of(StoredValue::string('Wool')), $parts, $this->options());

        self::assertSame(['Wool'], array_map(static fn (StoredValue $value): string => $value->asString(), $product->valueOf(null, $this->material, ValueKey::ALL_LOCALES, $parts)->all()));
    }

    private function product(): Product
    {
        return Product::create($this->type, new \DateTimeImmutable());
    }

    private function choice(string $code): string
    {
        foreach ($this->size->getChoices() as $choice) {
            if ($choice->getCode() === $code) {
                return $choice->getId();
            }
        }

        throw new \LogicException($code);
    }

    /**
     * @return \Closure(string): AttributeOption
     */
    private function options(): \Closure
    {
        return function (string $id): AttributeOption {
            foreach ($this->size->getChoices() as $choice) {
                if ($choice->getId() === $id) {
                    return $choice;
                }
            }

            throw new \LogicException($id);
        };
    }
}
