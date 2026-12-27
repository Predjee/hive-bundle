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
 * A Sulu page, such as the size guide.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class PageType extends AbstractAttributeType
{
    public const string KEY = 'page';

    public const string REFERENCE = 'page';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Reference)];
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        if ($input === null || $input === '') {
            return AttributeValue::empty();
        }
        if (! \is_string($input) || preg_match('/^[0-9a-f-]{36}$/D', $input) !== 1) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_reference');
        }

        return AttributeValue::of(StoredValue::reference(self::REFERENCE, $input));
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
            'type' => 'single_page_selection',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.page';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-document';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $page = $value->first();

        return $page === null ? PresentedValue::none() : new PresentedValue($context->referenceLabel($page), $page->asString());
    }
}
