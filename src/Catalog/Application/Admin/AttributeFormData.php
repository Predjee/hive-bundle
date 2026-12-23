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
            'filterable' => $attribute->isFilterable(),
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
     * The payload with the chosen kind's settings gathered under `settings`; other kinds' fields are dropped.
     *
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public static function message(array $payload, ?string $currentType = null): array
    {
        $type = \is_string($payload['type'] ?? null) && $payload['type'] !== '' ? $payload['type'] : $currentType;
        $prefix = $type === null ? null : self::settingField($type, '');
        $settings = [];
        foreach (array_filter($payload, static fn (string $key): bool => str_starts_with($key, 'settings_'), \ARRAY_FILTER_USE_KEY) as $key => $value) {
            unset($payload[$key]);
            if ($prefix !== null && str_starts_with($key, $prefix)) {
                $settings[substr($key, \strlen($prefix))] = $value;
            }
        }
        unset($payload['id'], $payload['fixedKind']);

        return $payload + [
            'settings' => $settings,
        ];
    }
}
