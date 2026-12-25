<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Product\CompletenessCalculator;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ValueKey;
use Yiggle\Hive\Catalog\Domain\Model\Variant;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\ChoiceType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\TextType;
use Yiggle\Hive\Tests\Support\Catalog\CatalogSetup;

final class CompletenessCalculatorTest extends TestCase
{
    private Attribute $name;

    private Attribute $size;

    private Attribute $material;

    private Product $product;

    private Variant $variant;

    protected function setUp(): void
    {
        $this->name = CatalogSetup::name();
        $this->size = CatalogSetup::attribute('size');
        $this->size->offerChoice(Code::of('s'), Labels::of([
            'en' => 'S',
        ]));
        $this->material = CatalogSetup::attribute('material', 'text');
        $type = ProductType::define(Code::of('shirt'), Labels::of([
            'en' => 'Shirt',
        ]), $this->name);
        $type->include($this->size, AttributeMode::PerVariant, true);
        $type->include($this->material, AttributeMode::Overridable, true);
        $type->varyIn([$this->size]);
        $this->product = Product::create($type, new \DateTimeImmutable());
        $this->variant = $this->product->addVariant([$this->size->getChoices()[0]->getId()], new \DateTimeImmutable());
    }

    public function testAVariantReadsAnOverridableValueFromItsProduct(): void
    {
        $this->set(null, $this->material, ValueKey::ALL_LOCALES, 'Cotton');
        $this->set($this->variant, $this->size, ValueKey::ALL_LOCALES, $this->size->getChoices()[0]->getId());

        $score = $this->calculator()->score($this->product, $this->variant, 'en');

        self::assertSame([2, 2, true], [$score->filled, $score->required, $score->complete]);
    }

    public function testAProductWithVariantsNeedsAnActiveCompleteVariant(): void
    {
        $this->set(null, $this->name, 'en', 'Shirt');
        $this->set(null, $this->material, ValueKey::ALL_LOCALES, 'Cotton');
        self::assertFalse($this->calculator()->score($this->product, null, 'en')->complete, 'Its variant has no size yet.');

        $this->set($this->variant, $this->size, ValueKey::ALL_LOCALES, $this->size->getChoices()[0]->getId());
        self::assertTrue($this->calculator()->score($this->product, null, 'en')->complete);

        $this->variant->enable(false);
        self::assertFalse($this->calculator()->score($this->product, null, 'en')->complete);
    }

    public function testATranslatableValueCountsOnlyInItsOwnLanguage(): void
    {
        $this->set(null, $this->name, 'en', 'Shirt');

        self::assertSame(['name', 'material'], $this->calculator()->missing($this->product, null, 'nl'));
        $score = $this->calculator()->score($this->product, null, 'nl');
        self::assertSame(['name', 'material'], $score->missing, 'The score keeps what is missing, for the list to name it.');
        self::assertSame($score->required - 2, $score->filled);
    }

    private function set(?Variant $variant, Attribute $attribute, string $locale, string $value): void
    {
        $kind = $attribute === $this->size ? StorageKind::Option : StorageKind::String;
        $stored = $kind === StorageKind::Option ? StoredValue::option($value) : StoredValue::string($value);
        $this->product->setValue($variant, $attribute, $locale, AttributeValue::of($stored), [ValuePart::single($kind)], fn (string $id): AttributeOption => $this->size->getChoices()[0]);
    }

    private function calculator(): CompletenessCalculator
    {
        return new CompletenessCalculator(new AttributeTypeRegistry(new ServiceLocator([
            'text' => static fn (): TextType => new TextType(),
            'choice' => static fn (): ChoiceType => new ChoiceType(),
        ])));
    }
}
