<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Yiggle\Hive\Form\Domain\Calculation\CalculationSettings;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AnswerDisplayInterface;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CalculatedFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\CalculationType;

/**
 * A sum with earlier answers, such as a surface. With payments switched on it can cost an amount per unit.
 *
 * @internal
 */
#[AsFieldType(self::KEY)]
final class CalculationFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, CalculatedFieldTypeInterface, AnswerDisplayInterface
{
    public const string KEY = CoreFieldType::CALCULATION;

    #[\Override]
    public function calculate(array $config, array $answers): ?float
    {
        return CalculationSettings::of($config)->result($answers);
    }

    #[\Override]
    public function displayValue(array $config, mixed $value): mixed
    {
        $settings = CalculationSettings::of($config);

        return \is_numeric($value) && $settings->unit !== '' ? $settings->text((float) $value, \Locale::getDefault()) : $value;
    }

    #[\Override]
    public function getSupportedConditionOperators(): array
    {
        return [ConditionOperator::GreaterThan, ConditionOperator::LessThan, ConditionOperator::Is, ConditionOperator::IsNot, ConditionOperator::IsFilled, ConditionOperator::IsEmpty];
    }

    #[\Override]
    public function getValueKind(): FieldValueKind
    {
        return FieldValueKind::Number;
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return CalculationType::class;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::of('hive_formula', 'formula', 'yiggle_hive.form.field.calculation.formula')->infoText('yiggle_hive.form.field.calculation.info')->mandatory(),
            FieldSetting::textLine('unit', 'yiggle_hive.form.field.calculation.unit')->colspan(6),
            FieldSetting::number('decimals', 'yiggle_hive.form.field.calculation.decimals')->colspan(6)->min('0')->max('4')->step('1'),
            FieldSetting::money('price', 'yiggle_hive.form.field.calculation.price')->infoText('yiggle_hive.form.field.calculation.price_info')->partOf(CoreFieldType::PRICE_PART),
        );
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        return [
            'settings' => CalculationSettings::of($config),
        ];
    }

    #[\Override]
    public function getConstraints(array $config): array
    {
        return [];
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-calculator';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_BASIC;
    }
}
