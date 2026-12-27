<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\RatingScale;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\RatingType;

/**
 * Stars or a number on a scale, stored as that number.
 *
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class RatingFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, PrefillableFieldTypeInterface
{
    public const string KEY = CoreFieldType::RATING;

    #[\Override]
    public function getSupportedConditionOperators(): array
    {
        return [...parent::getSupportedConditionOperators(), ConditionOperator::GreaterThan, ConditionOperator::LessThan];
    }

    #[\Override]
    public function getValueKind(): FieldValueKind
    {
        return FieldValueKind::Number;
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return RatingType::class;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::singleSelect(RatingScale::SETTING, 'yiggle_hive.form.field.rating.scale', [
                RatingScale::Stars->value => 'yiggle_hive.form.field.rating.scale_stars',
                RatingScale::Five->value => 'yiggle_hive.form.field.rating.scale_five',
                RatingScale::Ten->value => 'yiggle_hive.form.field.rating.scale_ten',
                RatingScale::Recommend->value => 'yiggle_hive.form.field.rating.scale_recommend',
            ]),
            FieldSetting::textLine('lowLabel', 'yiggle_hive.form.field.rating.low')->colspan(6),
            FieldSetting::textLine('highLabel', 'yiggle_hive.form.field.rating.high')->colspan(6),
            FieldSetting::textLine('help', 'yiggle_hive.form.field.text.help'),
        );
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $settings = FieldConfig::of($config);

        return [
            'required' => $settings->bool('required'),
            RatingScale::SETTING => RatingScale::of($config),
            'low_label' => $settings->nullableString('lowLabel'),
            'high_label' => $settings->nullableString('highLabel'),
            'help' => $settings->nullableString('help'),
        ];
    }

    #[\Override]
    public function prefillValue(array $config, string $raw): mixed
    {
        $value = filter_var(trim($raw), \FILTER_VALIDATE_INT);

        return \is_int($value) && \in_array($value, RatingScale::of($config)->values(), true) ? $value : null;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-heart';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_CHOICE;
    }
}
