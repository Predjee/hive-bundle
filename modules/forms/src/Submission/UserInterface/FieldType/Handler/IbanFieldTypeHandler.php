<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;
use Yiggle\Hive\Submission\UserInterface\Form\Type\TidiedTextType;

/**
 * The number of a bank account, such as for money to give back. Stored without spaces. It is never filled in from a link, where others could read it.
 *
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class IbanFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface
{
    public const string KEY = CoreFieldType::IBAN;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return TidiedTextType::class;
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
            new Assert\Iban(message: $this->translator->trans('yiggle_hive.form.validation.iban_format', [], 'yiggle_hive')),
        ];
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $settings = FieldConfig::of($config);

        return [
            'required' => $settings->bool('required'),
            'tidy' => static fn (string $typed): string => strtoupper((string) preg_replace('/[\s.-]+/u', '', $typed)),
            'attr' => [
                'placeholder' => $settings->string('placeholder'),
                'maxlength' => 50,
                'autocomplete' => 'off',
                'autocapitalize' => 'characters',
                'spellcheck' => 'false',
            ],
            'help' => $settings->nullableString('help'),
        ];
    }

    /**
     * @return positive-int
     */
    #[\Override]
    protected function maxLength(): int
    {
        return 34;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-euro';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_ADVANCED;
    }
}
