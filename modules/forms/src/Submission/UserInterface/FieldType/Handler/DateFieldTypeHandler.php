<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AnswerDisplayInterface;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\FieldValueKind;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Application\FieldValue\DateAnswer;
use Yiggle\Hive\Submission\UserInterface\FieldType\DateLimits;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

/**
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class DateFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, AnswerDisplayInterface
{
    public const string KEY = CoreFieldType::DATE;

    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly SiteClock $clock = new SiteClock(),
    ) {
    }

    #[\Override]
    public function getValueKind(): FieldValueKind
    {
        return FieldValueKind::Date;
    }

    #[\Override]
    public function displayValue(array $config, mixed $value): mixed
    {
        return DateAnswer::fromStored($value) ?? $value;
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return DateType::class;
    }

    #[\Override]
    public function getConstraints(array $config): array
    {
        $limits = DateLimits::of(FieldConfig::of($config), $this->clock->today());

        return [
            ...parent::getConstraints($config),
            new Assert\Type(\DateTimeInterface::class),
            ...$this->rangeConstraints($limits),
            ...$this->ageConstraints($limits),
        ];
    }

    /**
     * @return list<Constraint>
     */
    private function rangeConstraints(DateLimits $limits): array
    {
        $message = fn (string $key, \DateTimeImmutable $day): string => $this->translator->trans('yiggle_hive.form.validation.date.' . $key, [
            '%date%' => SiteClock::dayText($day, $this->translator->getLocale()),
        ], 'yiggle_hive');

        return array_values(array_filter([
            $limits->first === null ? null : new Assert\GreaterThanOrEqual(value: $limits->first, message: $message('min', $limits->first)),
            $limits->last === null ? null : new Assert\LessThanOrEqual(value: $limits->last, message: $message('max', $limits->last)),
        ]));
    }

    /**
     * Ages are counted on the day the form is filled in, e.g. a date of birth for children of 4 to 12.
     *
     * @return list<Constraint>
     */
    private function ageConstraints(DateLimits $limits): array
    {
        $message = fn (string $key, ?int $age): string => $this->translator->trans('yiggle_hive.form.validation.age.' . $key, [
            '%age%' => $age,
        ], 'yiggle_hive');

        return array_values(array_filter([
            $limits->minAge === null ? null : new Assert\LessThanOrEqual(value: $limits->lastBirthday(), message: $message('min', $limits->minAge)),
            $limits->maxAge === null ? null : new Assert\GreaterThanOrEqual(value: $limits->firstBirthday(), message: $message('max', $limits->maxAge)),
        ]));
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::of('date', 'min', 'yiggle_hive.form.field.date.min')->colspan(6),
            FieldSetting::of('date', 'max', 'yiggle_hive.form.field.date.max')->colspan(6),
            FieldSetting::number('minDays', 'yiggle_hive.form.field.date.min_days')->colspan(6)->step('1')->infoText('yiggle_hive.form.field.date.days_info'),
            FieldSetting::number('maxDays', 'yiggle_hive.form.field.date.max_days')->colspan(6)->step('1')->infoText('yiggle_hive.form.field.date.days_info'),
            FieldSetting::number('minAge', 'yiggle_hive.form.field.date.min_age')->colspan(6)->min('0')->step('1'),
            FieldSetting::number('maxAge', 'yiggle_hive.form.field.date.max_age')->colspan(6)->min('0')->step('1'),
        );
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        return [
            'required' => FieldConfig::of($config)->bool('required'),
            'widget' => 'single_text',
            'html5' => true,
            'attr' => DateLimits::of(FieldConfig::of($config), $this->clock->today())->attributes(),
        ];
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-calendar';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_BASIC;
    }
}
