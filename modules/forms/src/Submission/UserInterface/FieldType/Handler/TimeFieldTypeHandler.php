<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\FieldSetting;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\TimeLimits;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

/**
 * A time of the day, stored as `09:30`.
 *
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class TimeFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, PrefillableFieldTypeInterface
{
    public const string KEY = CoreFieldType::TIME;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return TimeType::class;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return FieldSetting::list(
            FieldSetting::textLine('min', 'yiggle_hive.form.field.time.min')->colspan(6),
            FieldSetting::textLine('max', 'yiggle_hive.form.field.time.max')->colspan(6),
            FieldSetting::textLine('help', 'yiggle_hive.form.field.text.help'),
        );
    }

    #[\Override]
    public function getConstraints(array $config): array
    {
        return [
            ...parent::getConstraints($config),
            new Assert\Callback($this->withinLimits(TimeLimits::of(FieldConfig::of($config)))),
        ];
    }

    private function withinLimits(TimeLimits $limits): \Closure
    {
        return function (mixed $time, ExecutionContextInterface $context) use ($limits): void {
            if (! \is_string($time) || $time === '' || $limits->allow($time)) {
                return;
            }
            $key = match (true) {
                $limits->last === null => 'min',
                $limits->first === null => 'max',
                default => 'between',
            };
            $context->addViolation($this->translator->trans('yiggle_hive.form.validation.time.' . $key, [
                '%first%' => $limits->first ?? '',
                '%last%' => $limits->last ?? '',
            ], 'yiggle_hive'));
        };
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $settings = FieldConfig::of($config);

        return [
            'required' => $settings->bool('required'),
            'widget' => 'single_text',
            'input' => 'string',
            'input_format' => 'H:i',
            'attr' => TimeLimits::of($settings)->attributes(),
            'help' => $settings->nullableString('help'),
        ];
    }

    #[\Override]
    public function prefillValue(array $config, string $raw): mixed
    {
        $time = TimeLimits::time($raw);

        return $time !== null && TimeLimits::of(FieldConfig::of($config))->allow($time) ? $time : null;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-clock';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_BASIC;
    }
}
