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
 * A web address, https or http only, so the website can link it safely.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class LinkType extends AbstractAttributeType
{
    public const string KEY = 'link';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::String)];
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $url = TextInput::line($input, 255);
        if ($url === '') {
            return AttributeValue::empty();
        }
        if (preg_match('~^https?://[^\s/?#]+\.\S*$~iD', $url) !== 1 || filter_var($url, \FILTER_VALIDATE_URL) === false) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_link');
        }

        return AttributeValue::of(StoredValue::string($url));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        return $value->first()?->asString();
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'url',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.link';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-link';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $url = $value->first()?->asString();

        return $url === null ? PresentedValue::none() : new PresentedValue($url, $url);
    }
}
