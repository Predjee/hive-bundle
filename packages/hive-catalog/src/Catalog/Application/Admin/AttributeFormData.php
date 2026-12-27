<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;

/**
 * The property form's fields and the property's data. Each kind's settings have fields of their own,
 * `settings_<kind>_<setting>`, so two kinds with a setting of the same name never share a field.
 *
 * @internal
 */
final class AttributeFormData
{
    public const string CHOICE_BLOCK = 'choice';

    private function __construct()
    {
    }

    public static function settingField(string $type, string $setting): string
    {
        return 'settings_' . $type . '_' . $setting;
    }

    /**
     * @return array<string, mixed>
     */
    public static function of(Attribute $attribute, string $locale): array
    {
        $data = [
            'id' => $attribute->getId(),
            'label' => $attribute->getLabels()->in($locale),
            'help' => $attribute->getHelp()->in($locale),
            'code' => $attribute->getCode()->value,
            'type' => $attribute->getType(),
            'group' => $attribute->getGroup()->getId(),
            'position' => $attribute->getPosition(),
            'translatable' => $attribute->isTranslatable(),
            'uniqueValues' => $attribute->hasUniqueValues(),
            'filterable' => $attribute->getFiltering()->isOn(),
            'shownToVisitors' => $attribute->getFiltering()->isShown(),
            'filterDisplay' => $attribute->getFiltering()->display()->value,
            'externalId' => $attribute->getExternalId(),
            'fixedKind' => $attribute->isName(),
            'choices' => array_map(static fn (AttributeOption $choice): array => [
                'type' => self::CHOICE_BLOCK,
                'code' => $choice->getCode(),
                'label' => $choice->getLabels()->in($locale),
            ], $attribute->getChoices()),
        ];
        foreach ($attribute->getSettings()->toArray() as $setting => $value) {
            $data[self::settingField($attribute->getType(), $setting)] = $value;
        }

        return $data;
    }

    /**
     * The chosen kind's settings from their own fields; other kinds' fields are left out.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public static function settings(array $payload, ?string $currentType = null): array
    {
        $type = \is_string($payload['type'] ?? null) && $payload['type'] !== '' ? $payload['type'] : $currentType;
        if ($type === null) {
            return [];
        }
        $prefix = self::settingField($type, '');
        $settings = [];
        foreach ($payload as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                $settings[substr($key, \strlen($prefix))] = $value;
            }
        }

        return $settings;
    }
}
