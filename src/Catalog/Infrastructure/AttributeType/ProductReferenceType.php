<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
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
 * Linked products or variants, such as accessories or spare parts, in order. The catalogue checks that each one exists
 * and is of an allowed product type.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class ProductReferenceType extends AbstractAttributeType
{
    public const string KEY = 'product';

    public const string PRODUCT = 'product';

    public const string VARIANT = 'variant';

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
        $types = \is_array($input['productTypes'] ?? null) ? array_values(array_filter($input['productTypes'], is_string(...))) : [];

        return AttributeSettings::of([
            'targets' => $settings->oneOf('targets', ['products', 'variants', 'both'], 'products'),
            'productTypes' => $types === [] ? null : $types,
            'max' => $settings->int('max', 1, 100),
        ]);
    }

    /**
     * Each item as `product:<uuid>` or `variant:<uuid>`.
     */
    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $targets = $settings->string('targets', 'products');
        $references = [];
        $items = \is_array($input) ? array_map(static fn (mixed $item): mixed => \is_string($item) && ! str_contains($item, ':') ? self::PRODUCT . ':' . $item : $item, $input) : $input;
        foreach (OptionInput::references($items, $settings->int('max')) as [$kind, $id]) {
            if (! \in_array($targets, ['both', $kind . 's'], true)) {
                throw InvalidAttributeInput::because('yiggle_hive.catalog.error.invalid_reference');
            }
            $references[] = StoredValue::reference($kind, $id);
        }

        return AttributeValue::list($references);
    }

    /**
     * @return list<string> product ids while only products can be linked, as the admin's selection reads them
     */
    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): array
    {
        $productsOnly = $settings->string('targets', 'products') === 'products';

        return array_map(static fn (StoredValue $item): string => $productsOnly ? $item->asString() : $item->referenceKind . ':' . $item->asString(), $value->all());
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [
            SettingsProperties::select('targets', 'yiggle_hive.catalog.setting.targets', [
                'products' => 'yiggle_hive.catalog.setting.targets_products',
                'variants' => 'yiggle_hive.catalog.setting.targets_variants',
                'both' => 'yiggle_hive.catalog.setting.targets_both',
            ]),
            SettingsProperties::number('max', 'yiggle_hive.catalog.setting.max_products'),
        ];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => CatalogAdminKeys::PRODUCT_SELECTION,
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.product';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-shop';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $items = $this->normalise($value, $context->settings);
        if ($items === []) {
            return PresentedValue::none();
        }

        return new PresentedValue(implode(', ', array_map($context->referenceLabel(...), $value->all())), $items);
    }
}
