<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\FieldType\Handler;

use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AbstractFieldTypeHandler;
use Yiggle\Hive\Form\Domain\FieldType\AsFieldType;
use Yiggle\Hive\Form\Domain\FieldType\CoreFieldType;
use Yiggle\Hive\Form\Domain\FieldType\PrefillableFieldTypeInterface;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Submission\UserInterface\FieldType\WebsiteFieldTypeInterface;

/**
 * A web address. Without `https://` it gets that, and nothing but a web address is accepted, so it is safe to link to.
 *
 * @internal Built-in field type handler.
 */
#[AsFieldType(self::KEY)]
final class UrlFieldTypeHandler extends AbstractFieldTypeHandler implements WebsiteFieldTypeInterface, PrefillableFieldTypeInterface
{
    public const string KEY = CoreFieldType::URL;

    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function getSymfonyType(): string
    {
        return UrlType::class;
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
            new Assert\Url(message: $this->translator->trans('yiggle_hive.form.validation.url_format', [], 'yiggle_hive'), protocols: ['http', 'https'], requireTld: true),
        ];
    }

    #[\Override]
    public function buildSymfonyOptions(array $config): array
    {
        $settings = FieldConfig::of($config);

        return [
            'required' => $settings->bool('required'),
            'default_protocol' => 'https',
            'attr' => [
                'placeholder' => $settings->string('placeholder'),
                'autocomplete' => 'url',
            ],
            'help' => $settings->nullableString('help'),
        ];
    }

    #[\Override]
    public function prefillValue(array $config, string $raw): mixed
    {
        $address = $this->prefillText($raw);

        return $address !== null && preg_match('~^https?://~i', $address) === 1 && filter_var($address, \FILTER_VALIDATE_URL) !== false ? $address : null;
    }

    /**
     * @return positive-int
     */
    #[\Override]
    protected function maxLength(): int
    {
        return 2000;
    }

    #[\Override]
    public function getAdminIcon(): string
    {
        return 'su-link';
    }

    #[\Override]
    public function getAdminCategory(): string
    {
        return self::CATEGORY_BASIC;
    }
}
