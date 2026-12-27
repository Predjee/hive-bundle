<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Pricing\Application\FieldType;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Application\Pricing\FormPrices;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Pricing\Application\FieldType\CalculationPrice;
use Yiggle\Hive\Shared\Domain\Money\Currency;

final class CalculationPriceTest extends TestCase
{
    public function testTheResultTimesThePriceOfOne(): void
    {
        $items = new CalculationPrice()->priceItems([
            'price' => '20.50',
            'unit' => 'm²',
        ], 12.5, Currency::of('EUR'));

        self::assertCount(1, $items);
        self::assertSame(25_625, $items[0]->totalMinor());
        self::assertStringStartsWith('12.5 m² × ', (string) $items[0]->description);
    }

    public function testAPriceOfOneMakesTheResultTheAmount(): void
    {
        $items = new CalculationPrice()->priceItems([
            'price' => 1,
        ], 0.1 + 0.2, Currency::of('EUR'));

        self::assertSame(30, $items[0]->totalMinor());
        self::assertNull($items[0]->description);
    }

    public function testNothingIsChargedWithoutAResultOrAPrice(): void
    {
        $price = new CalculationPrice();
        $euro = Currency::of('EUR');

        self::assertSame([], $price->priceItems([
            'price' => 5,
        ], null, $euro));
        self::assertSame([], $price->priceItems([
            'price' => 5,
        ], -2.0, $euro));
        self::assertSame([], $price->priceItems([], 4.0, $euro));
    }

    public function testOnlyACalculationWithAPriceMakesAFormCostMoney(): void
    {
        $prices = self::createStub(PriceCalculatorInterface::class);
        $prices->method('pricesFieldType')->willReturn(true);
        $prices->method('canCost')->willReturnCallback(static fn (string $type, array $config): bool => new CalculationPrice()->triggersReceiptUpdate($config));
        $form = new Form();
        $step = new Step();
        $form->formSteps()->add($step);
        $field = new Field();
        $field->changeType(CoreFieldType::CALCULATION);
        $step->addStepField(new StepField($step, $field));

        self::assertFalse(new FormPrices($prices)->onFields($form));
        $field->configure([
            'price' => '5.00',
        ]);
        self::assertTrue(new FormPrices($prices)->onFields($form));
    }
}
