<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\AttributeType;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Catalog\Application\Measurement\MeasurementRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeTypeInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\ChoicesType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\DateType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\DecimalType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\LinkType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\MeasurementType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\ProductReferenceType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\RangeType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\RichTextType;
use Yiggle\Hive\Catalog\Infrastructure\AttributeType\TextType;
use Yiggle\Hive\Catalog\Infrastructure\Measurement\WeightFamily;

final class ShippedTypesTest extends TestCase
{
    public function testAWeightIsStoredInMilligramsAndShownInTheChosenUnit(): void
    {
        $type = new MeasurementType(new MeasurementRegistry(new ServiceLocator([
            'weight' => static fn (): WeightFamily => new WeightFamily(),
        ])));
        $settings = $type->normaliseSettings([
            'family' => 'weight',
            'unit' => 'kg',
            'decimals' => 2,
        ]);

        $value = $type->denormalise('1,25', $settings);

        self::assertSame(1_250_000, $value->first()?->asInteger());
        self::assertSame('1.25', $type->normalise($value, $settings));
        self::assertSame('1,25 kg', $type->present($value, new PresentationContext($settings, 'nl'))->text);
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise('1.255', $settings), 'too_many_decimals');
    }

    public function testADecimalRespectsItsBounds(): void
    {
        $type = new DecimalType();
        $settings = $type->normaliseSettings([
            'scale' => 1,
            'min' => '0',
            'max' => '10',
        ]);

        self::assertSame('9.5', $type->normalise($type->denormalise(9.5, $settings), $settings));
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise('10.5', $settings), 'out_of_bounds');
    }

    public function testARangeMayStayOpenButNotRunBackwards(): void
    {
        $type = new RangeType();
        $settings = $type->normaliseSettings([]);

        self::assertSame([
            'from' => '4',
            'to' => null,
        ], $type->normalise($type->denormalise([
            'from' => 4,
        ], $settings), $settings));
        self::assertSame('≥ 4 years', $type->present($type->denormalise([
            'from' => 4,
        ], AttributeSettings::of([
            'suffix' => 'years',
        ])), new PresentationContext(AttributeSettings::of([
            'suffix' => 'years',
        ]), 'en'))->text);
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise([
            'from' => 8,
            'to' => 4,
        ], $settings), 'from_above_to');
    }

    public function testFormattedTextKeepsOnlySafeMarkup(): void
    {
        $type = new RichTextType();

        $html = $type->denormalise('<p onclick="x()">Soft <strong>cotton</strong><script>alert(1)</script></p><a href="javascript:x()">link</a>', AttributeSettings::none())->first()?->asString();

        self::assertSame('<p>Soft <strong>cotton</strong></p><a rel="noopener noreferrer">link</a>', $html);
        self::assertTrue($type->denormalise('<p> </p>', AttributeSettings::none())->isEmpty());
    }

    public function testAWebAddressMustBeHttp(): void
    {
        $type = new LinkType();

        self::assertSame('https://example.com/size-guide', $type->denormalise('https://example.com/size-guide', AttributeSettings::none())->first()?->asString());
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise('javascript:alert(1)', AttributeSettings::none()), 'invalid_link');
    }

    public function testTextKeepsToItsLength(): void
    {
        $type = new TextType();
        $settings = $type->normaliseSettings([
            'maxLength' => 5,
        ]);

        self::assertSame('a b', $type->normalise($type->denormalise("  a\nb ", $settings), $settings));
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise('abcdef', $settings), 'text_too_long');
    }

    public function testADateStaysBetweenItsBounds(): void
    {
        $type = new DateType();
        $settings = $type->normaliseSettings([
            'earliest' => '2026-01-01',
        ]);

        self::assertSame('2026-03-01', $type->normalise($type->denormalise('2026-03-01', $settings), $settings));
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise('2025-12-31', $settings), 'out_of_bounds');
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise('2026-02-30', $settings), 'not_a_date');
    }

    public function testSeveralChoicesKeepTheirOrderAndLimit(): void
    {
        $type = new ChoicesType();
        $settings = $type->normaliseSettings([
            'max' => 2,
        ]);

        self::assertSame(['b', 'a'], $type->normalise($type->denormalise(['b', 'a', 'b'], $settings), $settings));
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise(['a', 'b', 'c'], $settings), 'too_many_values');
    }

    public function testLinkedProductsFollowTheAllowedTargets(): void
    {
        $type = new ProductReferenceType();
        $settings = $type->normaliseSettings([
            'targets' => 'products',
        ]);
        $product = '01990000-0000-7000-8000-00000000000a';

        self::assertSame([$product], $type->normalise($type->denormalise(['product:' . $product], $settings), $settings), 'The admin selection reads bare ids.');
        self::assertSame([$product], $type->normalise($type->denormalise([$product], $settings), $settings));
        $this->assertRefused(static fn (): AttributeValue => $type->denormalise(['variant:01990000-0000-7000-8000-00000000000b'], $settings), 'invalid_reference');
    }

    public function testOnlyTheRightTypesCanBeAxes(): void
    {
        $axes = array_map(static fn (AttributeTypeInterface $type): bool => $type->canBeAxis(), [new ChoicesType(), new TextType(), new DateType()]);

        self::assertSame([false, false, false], $axes);
    }

    private function assertRefused(\Closure $input, string $reason): void
    {
        try {
            $input();
            self::fail('The input was accepted.');
        } catch (InvalidAttributeInput $refusal) {
            self::assertSame('yiggle_hive.catalog.error.' . $reason, $refusal->getMessage());
        }
    }
}
