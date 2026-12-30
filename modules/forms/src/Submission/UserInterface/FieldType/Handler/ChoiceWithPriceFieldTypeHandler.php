<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Media\MediaUrlResolverInterface;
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
use Yiggle\Hive\Submission\UserInterface\Form\Offer\OfferedChoiceTypeExtension;

/**
 * @internal Built-in field type handler.
 * @phpstan-import-type Option from FieldConfig
 */
#[AsFieldType(self::KEY)]
final class ChoiceWithPriceFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, PrefillableFieldTypeInterface, OptionSourceFieldTypeInterface
{
    public const string KEY = CoreFieldType::CHOICE_WITH_PRICE;

    /**
     * How the form theme gets the picture of a choice.
     */
    public const string IMAGE = 'data-hive-image';

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly ?MediaUrlResolverInterface $media = null,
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
                'select' => 'yiggle_hive.form.field.choice.presentation_list',
                'radio' => 'yiggle_hive.form.field.choice.presentation_all',
                'cards' => 'yiggle_hive.form.field.choice.presentation_cards',
                'tiles' => 'yiggle_hive.form.field.choice.presentation_tiles',
                'calendar' => 'yiggle_hive.form.field.choice.presentation_calendar',
            ])->colspan(4),
            FieldSetting::toggle('multiple', 'yiggle_hive.form.field.choice.multiple')->colspan(4),
            FieldSetting::shownPrice(),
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
            FieldSetting::of('single_media_selection', 'image', 'yiggle_hive.form.field.choice.image')->mandatory(false)->colspan(8)->param('types', 'image')->infoText('yiggle_hive.form.field.choice.image_info'),
        ];
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $presentation = FieldConfig::of($config)->string('presentation');
        $isOffer = \in_array($presentation, OfferedChoiceTypeExtension::LOOKS, true);
        $showsAll = $isOffer || $presentation === 'radio';
        $settings = $showsAll ? $this->pictured($config) : FieldConfig::of($config);
        $choices = [];
        $attributes = [];
        foreach ($settings->options() as $option) {
            if ($option['offered']) {
                $choices[$this->shownLabel($option)] = $option['value'];
                $attributes[$option['value']] = self::attributes($option, $showsAll);
            }
        }

        return [
            'required' => $settings->bool('required'),
            'choices' => $choices,
            'choice_attr' => static fn (string $choice): array => $attributes[$choice] ?? [],
            'multiple' => $settings->bool('multiple'),
            'expanded' => $showsAll,
            'placeholder' => $this->translator->trans(
                $showsAll ? 'yiggle_hive.form.choice.none' : 'yiggle_hive.form.choice.select_option',
                [],
                'yiggle_hive'
            ),
            'empty_data' => null,
            ...($isOffer ? OfferedChoiceTypeExtension::show($settings) : []),
        ];
    }

    /**
     * The picture an editor chose for an option, by its address, as the options of a source have it.
     *
     * @param array<string, mixed> $config
     */
    private function pictured(array $config): FieldConfig
    {
        $config['options'] = array_map(fn (mixed $option): mixed => \is_array($option) && \is_array($option['image'] ?? null) ? [
            ...$option,
            'image' => $this->pictureAddress($option['image']),
        ] : $option, \is_array($config['options'] ?? null) ? $config['options'] : []);

        return FieldConfig::of($config);
    }

    /**
     * @param array<mixed> $chosen as the media selection of Sulu stores it
     */
    private function pictureAddress(array $chosen): ?string
    {
        return \is_int($chosen['id'] ?? null) ? $this->media?->resolve($chosen['id'], $this->translator->getLocale()) : null;
    }

    /**
     * @param Option $option
     *
     * @return array<string, string>
     */
    private static function attributes(array $option, bool $showsAll): array
    {
        return array_filter([
            'disabled' => $option['soldOut'] ? 'disabled' : null,
            self::IMAGE => $showsAll ? $option['image'] : null,
        ]);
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
