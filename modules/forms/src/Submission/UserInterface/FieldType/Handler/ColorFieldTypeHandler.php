<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\ColorCode;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\ColorType;

/**
 * A colour, stored as `#c77700`.
 *
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class ColorFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, PrefillableFieldTypeInterface
{
    public const string KEY = CoreFieldType::COLOR;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return ColorType::class;
    }

    #[\Override]
    public function getSuluProperties(): array
    {
        return $this->commonSuluTextProps('yiggle_hive.form.field.text');
    }

    #[\Override]
    public function getConstraints(array $config): array
    {
        return [
            ...parent::getConstraints($config),
            new Assert\Regex(pattern: ColorCode::PATTERN, message: $this->translator->trans('yiggle_hive.form.validation.color_format', [], 'yiggle_hive')),
        ];
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $settings = FieldConfig::of($config);

        return [
            'required' => $settings->bool('required'),
            'attr' => [
                'placeholder' => $settings->string('placeholder') ?: '#c77700',
                'maxlength' => 7,
                'autocomplete' => 'off',
                'spellcheck' => 'false',
                'pattern' => '\s*#?([0-9a-fA-F]{3}|[0-9a-fA-F]{6})\s*',
            ],
            'help' => $settings->nullableString('help'),
        ];
    }

    #[\Override]
    public function prefillValue(array $config, string $raw): mixed
    {
        $code = ColorCode::tidy($raw);

        return ColorCode::isOne($code) ? $code : null;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-paint';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_CHOICE;
    }
}
