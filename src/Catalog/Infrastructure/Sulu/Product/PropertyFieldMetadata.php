<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\Sulu\Product;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\OptionMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;
use Yiggle\Hive\Catalog\Application\Admin\ProductFormData;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;

/**
 * The fields of a property on the product form, from what its type returns: one field, or one per part. The labels are
 * the property's own, not translation keys.
 *
 * @internal
 */
final readonly class PropertyFieldMetadata
{
    public function __construct(
        private AttributeTypeRegistry $types,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @return list<FieldMetadata>
     */
    public function fields(Attribute $attribute, string $locale, ?string $help = null): array
    {
        $type = $this->types->get($attribute->getType());
        $property = $type->valueProperty($attribute->getSettings());
        $label = $attribute->getLabels()->in($locale) ?? $attribute->getLabels()->first();
        $parts = $property['parts'] ?? null;
        if (! \is_array($parts)) {
            $field = $this->field(ProductFormData::field($attribute->getCode()->value), $property, self::withSuffix($label, $property), $locale);
            if ($type->usesChoices()) {
                $this->creatable($field, $attribute, $property);
                $field->addOption($this->choices($attribute, $locale));
            }
            $field->setDescription($help ?? $attribute->getHelp()->in($locale) ?? '', $locale);

            return [$field];
        }

        $fields = [];
        foreach ($parts as $part => $partProperty) {
            $partProperty = \is_array($partProperty) ? $partProperty : [];
            $title = \is_string($partProperty['title'] ?? null) ? $this->translator->trans($partProperty['title'], [], 'admin', $locale) : (string) $part;
            $field = $this->field(ProductFormData::field($attribute->getCode()->value, (string) $part), $partProperty, $label . ' – ' . $title, $locale);
            $field->setColSpan(6);
            $fields[] = $field;
        }

        return $fields;
    }

    /**
     * @param array<array-key, mixed> $property
     */
    private function field(string $name, array $property, string $label, string $locale): FieldMetadata
    {
        $field = new FieldMetadata($name);
        $field->setType(\is_string($property['type'] ?? null) ? $property['type'] : 'text_line');
        $field->setLabel($label, $locale);
        $field->setColSpan(12);
        if (\is_array($property['request_parameters'] ?? null)) {
            $field->addOption(self::collection('request_parameters', $property['request_parameters']));
        }
        foreach ($property as $option => $value) {
            if (\in_array($option, ['type', 'title', 'suffix', 'parts'], true) || ! (\is_string($value) || \is_int($value) || \is_bool($value))) {
                continue;
            }
            $metadata = new OptionMetadata();
            $metadata->setName((string) $option);
            $metadata->setValue($value);
            $field->addOption($metadata);
        }

        return $field;
    }

    /**
     * @param array<array-key, mixed> $values texts by name
     */
    private static function collection(string $name, array $values): OptionMetadata
    {
        $collection = new OptionMetadata();
        $collection->setName($name);
        $collection->setType('collection');
        foreach (array_filter($values, is_string(...)) as $key => $value) {
            $option = new OptionMetadata();
            $option->setName((string) $key);
            $option->setValue($value);
            $collection->addValueOption($option);
        }

        return $collection;
    }

    /**
     * A choice property is chosen in a field that can also add a choice to it; `select` takes several.
     *
     * @param array<array-key, mixed> $property
     */
    private function creatable(FieldMetadata $field, Attribute $attribute, array $property): void
    {
        $field->setType(CatalogAdminKeys::CHOICE_FIELD);
        foreach ([
            'property' => $attribute->getId(),
            'multiple' => ($property['type'] ?? null) === 'select',
        ] as $name => $value) {
            $option = new OptionMetadata();
            $option->setName($name);
            $option->setValue($value);
            $field->addOption($option);
        }
    }

    private function choices(Attribute $attribute, string $locale): OptionMetadata
    {
        $values = new OptionMetadata();
        $values->setName('values');
        $values->setType('collection');
        foreach ($attribute->getChoices() as $choice) {
            $value = new OptionMetadata();
            $value->setName($choice->getId());
            $value->setTitle($choice->getLabels()->in($locale) ?? $choice->getLabels()->first(), $locale);
            $values->addValueOption($value);
        }

        return $values;
    }

    /**
     * @param array<array-key, mixed> $property
     */
    private static function withSuffix(string $label, array $property): string
    {
        return \is_string($property['suffix'] ?? null) && $property['suffix'] !== '' ? $label . ' (' . $property['suffix'] . ')' : $label;
    }
}
