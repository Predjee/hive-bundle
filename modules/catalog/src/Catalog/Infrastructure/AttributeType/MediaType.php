<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * Images or files from Sulu's media library, in order. The catalogue checks that each one exists.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class MediaType extends AbstractAttributeType
{
    public const string KEY = 'media';

    public const string REFERENCE = 'media';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Reference)];
    }

    #[\Override]
    public function multiple(AttributeSettings $settings): bool
    {
        return true;
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        $settings = SettingsInput::of($input);

        return AttributeSettings::of([
            'imagesOnly' => $settings->bool('imagesOnly'),
            'max' => $settings->int('max', 1, 100),
        ]);
    }

    /**
     * Sulu's media selection sends `{ids: [...]}`.
     */
    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $ids = \is_array($input) && \array_key_exists('ids', $input) ? $input['ids'] : $input;
        if (\is_array($ids) && ! array_all($ids, self::isId(...))) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_reference');
        }

        return AttributeValue::list(array_map(
            static fn (string $id): StoredValue => StoredValue::reference(self::REFERENCE, $id),
            OptionInput::ids($ids, $settings->int('max')),
        ));
    }

    /**
     * @return array{ids: list<int>}
     */
    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): array
    {
        return [
            'ids' => array_map(static fn (StoredValue $media): int => (int) $media->asString(), $value->all()),
        ];
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [
            SettingsProperties::toggle('imagesOnly', 'yiggle_hive.catalog.setting.images_only'),
            SettingsProperties::number('max', 'yiggle_hive.catalog.setting.max_media'),
        ];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'media_selection',
            'types' => $settings->bool('imagesOnly') ? 'image' : null,
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.media';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-image';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $ids = $this->normalise($value, $context->settings)['ids'];
        if ($ids === []) {
            return PresentedValue::none();
        }

        return new PresentedValue(implode(', ', array_map($context->referenceLabel(...), $value->all())), $ids);
    }

    private static function isId(mixed $id): bool
    {
        return \is_int($id) || (\is_string($id) && ctype_digit($id));
    }
}
