<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * Plain text over several lines.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class LongTextType extends AbstractAttributeType
{
    public const string KEY = 'long_text';

    private const int MAX = 65_000;

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Text)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        return AttributeSettings::of([
            'maxLength' => SettingsInput::of($input)->int('maxLength', 1, self::MAX),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $text = TextInput::block($input, $settings->int('maxLength') ?? self::MAX);

        return $text === '' ? AttributeValue::empty() : AttributeValue::of(StoredValue::text($text));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        return $value->first()?->asString();
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [SettingsProperties::number('maxLength', 'yiggle_hive.catalog.setting.max_length')];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'text_area',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.long_text';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $text = $value->first()?->asString();

        return $text === null ? PresentedValue::none() : new PresentedValue($text, $text);
    }
}
