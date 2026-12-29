<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\FieldType\FieldTypeRegistry;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\RowContainerFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\Application\Rows\CountedRows;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\RepeatableGroupType;

/**
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class RepeatableGroupFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, RowContainerFieldTypeInterface
{
    public const string KEY = CoreFieldType::REPEATABLE_GROUP;

    /**
     * Of the rest of a step.
     */
    private const int OTHER_INPUTS = 100;

    public function __construct(
        private readonly FieldTypeRegistry $registry,
        private readonly TranslatorInterface $translator,
        #[Autowire(param: 'yiggle_hive.limits.max_repeatable_rows')]
        private readonly int $maxRepeatableRows,
    ) {
    }

    #[\Override]
    public function getSupportedConditionOperators(): array
    {
        return [ConditionOperator::IsFilled, ConditionOperator::IsEmpty];
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return RepeatableGroupType::class;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        $kinds = [];
        foreach ($this->registry->all() as $key => $handler) {
            if ($key !== self::KEY && $handler->isAllowedInsideRepeatableGroup()) {
                $kinds[$key] = [
                    'title' => 'yiggle_hive.form.field.type.' . $key,
                    'settings' => $handler->getSuluProperties(),
                ];
            }
        }

        return FieldSetting::list(
            FieldSetting::singleSelect('presentation', 'yiggle_hive.form.field.repeatable_group.presentation', [
                'rows' => 'yiggle_hive.form.field.repeatable_group.presentation_rows',
                CountedRows::PRESENTATION => 'yiggle_hive.form.field.repeatable_group.presentation_counts',
            ]),
            FieldSetting::number('minRows', 'yiggle_hive.form.field.repeatable_group.min_rows')->colspan(6)->min('0')->step('1'),
            FieldSetting::number('maxRows', 'yiggle_hive.form.field.repeatable_group.max_rows')->colspan(6)->min('0')->step('1'),
            FieldSetting::toggle('takesList', 'yiggle_hive.form.field.repeatable_group.takes_list'),
            FieldSetting::textLine('rowLabel', 'yiggle_hive.form.field.repeatable_group.row_label'),
            FieldSetting::textLine('addLabel', 'yiggle_hive.form.field.repeatable_group.add_label')->colspan(6),
            FieldSetting::textLine('removeLabel', 'yiggle_hive.form.field.repeatable_group.remove_label')->colspan(6),
            FieldSetting::block('rowFields', 'yiggle_hive.form.field.repeatable_group.row_fields', $kinds),
        );
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        return [
            'fields_config' => $config,
            'most_rows' => $this->maximum(FieldConfig::of($config)),
            'label' => FieldConfig::of($config)->nullableString('label'),
            'required' => FieldConfig::of($config)->bool('required'),
            'translation_domain' => 'yiggle_hive',
            'data_class' => null,
            'error_bubbling' => false,
        ];
    }

    #[\Override]
    public function getConstraints(array $config): array
    {
        $settings = FieldConfig::of($config);
        $message = fn (string $key): string => $this->translator->trans($key, [], 'yiggle_hive');

        return [...parent::getConstraints($config), new Assert\Count(
            // Somebody who chooses nothing sends no row at all, where a group with rows always has one.
            min: max(CountedRows::of($config) !== null && $settings->bool('required') ? 1 : 0, $settings->int('minRows', 0)),
            max: $this->maximum($settings),
            exactMessage: $message('yiggle_hive.form.validation.repeatable_group.exact_rows'),
            minMessage: $message('yiggle_hive.form.validation.repeatable_group.min_rows'),
            maxMessage: $message('yiggle_hive.form.validation.repeatable_group.max_rows'),
        )];
    }

    /**
     * @return int<1, max>
     */
    private function maximum(FieldConfig $settings): int
    {
        $configured = $settings->int('maxRows', 0);

        return max(1, min($configured > 0 ? $configured : \PHP_INT_MAX, $this->maxRepeatableRows, self::fitting(\count($settings->rowFields()))));
    }

    /**
     * PHP drops what a request has beyond `max_input_vars` without a word, and the last people of a list with it.
     */
    private static function fitting(int $fields): int
    {
        $most = (int) \ini_get('max_input_vars');

        return $most < 1 ? \PHP_INT_MAX : intdiv($most - self::OTHER_INPUTS, max(1, $fields));
    }

    #[\Override]
    public function isAllowedInsideRepeatableGroup(): bool
    {
        return false;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-th-list';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_ADVANCED;
    }
}
