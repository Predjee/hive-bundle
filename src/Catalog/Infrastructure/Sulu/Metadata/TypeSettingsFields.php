<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Metadata;

use Yiggle\Hive\Catalog\Application\Admin\AttributeFormData;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeTypeInterface;
use Yiggle\Hive\Shared\Application\Admin\Metadata\AdminFormBuilder;

/**
 * Each kind's own settings, shown only while that kind is chosen.
 *
 * @internal
 */
final class TypeSettingsFields
{
    private function __construct()
    {
    }

    /**
     * @param array<string, AttributeTypeInterface> $types by key
     */
    public static function add(AdminFormBuilder $form, array $types): void
    {
        foreach ($types as $key => $type) {
            foreach ($type->settingsProperties() as $property) {
                self::field($form, $key, $property);
            }
        }
    }

    /**
     * @param array<string, mixed> $property
     */
    private static function field(AdminFormBuilder $form, string $type, array $property): void
    {
        $name = $property['name'] ?? null;
        $fieldType = $property['type'] ?? null;
        if (! \is_string($name) || ! \is_string($fieldType)) {
            return;
        }
        $field = $form->field(AttributeFormData::settingField($type, $name), $fieldType, self::meta($property, 'title'))
            ->colspan(\is_int($property['colspan'] ?? null) ? $property['colspan'] : 6)
            ->visibleIf(\sprintf("type == '%s'", $type));
        $choices = self::choices($property);
        if ($choices !== []) {
            $field->choices($choices);
        }
        if (\is_string($property['choices_from'] ?? null)) {
            $field->choicesFrom($property['choices_from']);
        }
        $help = self::meta($property, 'info_text');
        if ($help !== null) {
            $field->help($help);
        }
    }

    /**
     * @param array<string, mixed> $property
     */
    private static function meta(array $property, string $key): ?string
    {
        $meta = $property['meta'] ?? null;

        return \is_array($meta) && \is_string($meta[$key] ?? null) ? $meta[$key] : null;
    }

    /**
     * @param array<string, mixed> $property
     *
     * @return array<string, string> value => label translation key
     */
    private static function choices(array $property): array
    {
        $values = $property['options']['values']['value'] ?? null;
        $choices = [];
        foreach (\is_array($values) ? $values : [] as $value) {
            if (\is_array($value) && \is_string($value['name'] ?? null) && \is_string($value['title'] ?? null)) {
                $choices[$value['name']] = $value['title'];
            }
        }

        return $choices;
    }
}
