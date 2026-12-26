<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Tax\Application;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceInterface;
use Yiggle\Hive\Form\Application\OptionSource\OptionSourceRegistry;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLineSourceRegistry;
use Yiggle\Hive\Ordering\Application\OrderLine\TaxedOrderLinesInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Shared\Domain\Tax\TaxCategory;
use Yiggle\Hive\Tax\Application\FormTaxCategories;
use Yiggle\Hive\Tests\Support\Payment\InMemoryFormPaymentSettings;

final class FormTaxCategoriesTest extends TestCase
{
    public function testAFormWithoutVatRatesUsesNoKindOfVat(): void
    {
        $form = self::form([
            'price' => '10.00',
        ]);

        self::assertSame([], self::categories()->of($form));
    }

    public function testRatesOnFieldsAndInRepeatingGroupsAreCollected(): void
    {
        $form = self::form([
            'taxCategory' => 'reduced',
        ], [
            'rowFields' => [[
                'type' => 'number',
                'taxCategory' => 'reduced',
            ], [
                'type' => 'number',
                'taxCategory' => 'zero',
            ]],
        ]);

        self::assertSame([TaxCategory::Reduced, TaxCategory::Zero], self::categories()->of($form));
    }

    public function testSourcedOptionsBringTheirOwnCategory(): void
    {
        $form = new Form('form');
        $step = new Step('step');
        $form->formSteps()->add($step);
        $field = new Field('menu');
        $field->changeType(CoreFieldType::CHOICE_WITH_PRICE);
        $field->configure([
            'optionSource' => 'menu',
        ]);
        $step->addStepField(new StepField($step, $field));

        $source = new class() implements OptionSourceInterface {
            public function label(): string
            {
                return 'Menu';
            }

            public function options(): array
            {
                return [new SourceOption('soup', 'Soup', 500, TaxCategory::Reduced), new SourceOption('free', 'Free', 0)];
            }
        };

        self::assertSame([TaxCategory::Reduced], self::categories(new OptionSourceRegistry(new ServiceLocator([
            'menu' => static fn (): OptionSourceInterface => $source,
        ])))->of($form));
    }

    public function testOrderLinesCarryWhatTheirSourceSaysAndElseTheStandardRate(): void
    {
        self::assertSame([TaxCategory::Standard], self::ofSource(self::createStub(OrderLineSourceInterface::class)));

        $taxed = self::createStub(TaxedOrderLinesInterface::class);
        $taxed->method('taxCategories')->willReturn([TaxCategory::Reduced, TaxCategory::Standard, TaxCategory::Reduced]);
        self::assertSame([TaxCategory::Standard, TaxCategory::Reduced], self::ofSource($taxed));
    }

    /**
     * @return list<TaxCategory>
     */
    private static function ofSource(OrderLineSourceInterface $source): array
    {
        $lines = new OrderLineSourceRegistry(new ServiceLocator([
            'cart' => static fn (): OrderLineSourceInterface => $source,
        ]), [
            'cart' => 'form',
        ]);

        return new FormTaxCategories(new OptionSourceRegistry(), $lines, new InMemoryFormPaymentSettings())->of(self::form([]));
    }

    /**
     * @param array<string, mixed> ...$configs
     */
    private static function form(array ...$configs): Form
    {
        $form = new Form('form');
        $step = new Step('step');
        $form->formSteps()->add($step);
        foreach ($configs as $index => $config) {
            $field = new Field('field-' . $index);
            $field->changeType('number');
            $field->configure($config);
            $step->addStepField(new StepField($step, $field));
        }

        return $form;
    }

    public function testTheRateOfTheFixedAmountCounts(): void
    {
        $form = self::form([]);
        $settings = InMemoryFormPaymentSettings::with($form, new PaymentSettings(fixedAmount: '12.50')->withFixedAmountTax(TaxCategory::Reduced, false));

        self::assertSame([TaxCategory::Reduced], new FormTaxCategories(new OptionSourceRegistry(), new OrderLineSourceRegistry(), $settings)->of($form));
    }

    public function testARateWithoutAFixedAmountDoesNotCount(): void
    {
        $form = self::form([]);
        $settings = InMemoryFormPaymentSettings::with($form, new PaymentSettings()->withFixedAmountTax(TaxCategory::Reduced, false));

        self::assertSame([], new FormTaxCategories(new OptionSourceRegistry(), new OrderLineSourceRegistry(), $settings)->of($form));
    }

    private static function categories(OptionSourceRegistry $sources = new OptionSourceRegistry()): FormTaxCategories
    {
        return new FormTaxCategories($sources, new OrderLineSourceRegistry(), new InMemoryFormPaymentSettings());
    }
}
