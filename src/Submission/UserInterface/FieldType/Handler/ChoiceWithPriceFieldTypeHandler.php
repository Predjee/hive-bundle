<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Form\Domain\FieldType\OptionSourceFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

/**
 * @internal Built-in field type handler.
 * @phpstan-import-type Option from FieldConfig
 */
#[AsFieldType(self::KEY)]
final class ChoiceWithPriceFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, PrefillableFieldTypeInterface, OptionSourceFieldTypeInterface
{
    public const string KEY = CoreFieldType::CHOICE_WITH_PRICE;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function getSupportedConditionOperators(): array
    {
        return [...parent::getSupportedConditionOperators(), ConditionOperator::IsOneOf, ConditionOperator::IsNoneOf];
    }

    #[\Override]
    public function getValueKind(): FieldValueKind
    {
        return FieldValueKind::Options;
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return ChoiceType::class;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::singleSelect('presentation', 'yiggle_hive.form.field.choice.presentation', [
                'select' => 'Select',
                'radio' => 'Radio (expanded)',
            ])->colspan(4),
            FieldSetting::toggle('multiple', 'yiggle_hive.form.field.choice.multiple')->colspan(4),
            FieldSetting::textLine('receiptLabel', 'yiggle_hive.form.field.receipt.label')->partOf(CoreFieldType::PRICE_PART)->colspan(4),
            FieldSetting::block('options', 'yiggle_hive.form.field.choice.options_with_price', [
                'option' => [
                    'title' => 'yiggle_hive.form.field.choice.option',
                    'settings' => self::optionSettings(),
                ],
            ]),
        );
    }

    /**
     * @return list<FieldSetting>
     */
    private static function optionSettings(): array
    {
        return [
            FieldSetting::textLine('label')->mandatory()->colspan(4),
            FieldSetting::textLine('value')->mandatory()->colspan(4),
            FieldSetting::money('price', 'yiggle_hive.form.field.choice.price')->partOf(CoreFieldType::PRICE_PART)->mandatory(false)->colspan(4),
            FieldSetting::of('hive_option_capacity', 'capacity', 'yiggle_hive.form.field.choice.capacity')->mandatory(false)->colspan(4)->min('0')->step('1'),
        ];
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $settings = FieldConfig::of($config);
        $choices = [];
        $soldOut = [];
        foreach ($settings->options() as $option) {
            if ($option['offered']) {
                $choices[$this->shownLabel($option)] = $option['value'];
                $soldOut[$option['value']] = $option['soldOut'];
            }
        }

        return [
            'required' => $settings->bool('required'),
            'choices' => $choices,
            'choice_attr' => static fn (string $choice): array => $soldOut[$choice] ?? false ? [
                'disabled' => 'disabled',
            ] : [],
            'multiple' => $settings->bool('multiple'),
            'expanded' => $settings->string('presentation', 'select') === 'radio',
            'placeholder' => $this->translator->trans(
                'yiggle_hive.form.choice.select_option',
                [],
                'yiggle_hive'
            ),
            'empty_data' => null,
        ];
    }

    /**
     * @param Option $option
     */
    private function shownLabel(array $option): string
    {
        $label = $option['hint'] === null ? $option['label'] : $option['label'] . ' – ' . $option['hint'];

        return $option['soldOut'] ? $label . ' – ' . $this->translator->trans('yiggle_hive.form.choice.sold_out', [], 'yiggle_hive') : $label;
    }

    #[\Override]
    public function prefillValue(array $config, string $raw): mixed
    {
        $allowed = array_map(static fn (array $option): string => (string) $option['value'], FieldConfig::of($config)->options());

        $values = array_values(array_unique(array_filter(array_map(trim(...), explode(',', $raw)), static fn (string $value): bool => $value !== '')));
        if ($values === [] || array_diff($values, $allowed) !== []) {
            return null;
        }

        if (FieldConfig::of($config)->bool('multiple')) {
            return $values;
        }

        return \count($values) === 1 ? $values[0] : null;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-list-ul';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_CHOICE;
    }
}
