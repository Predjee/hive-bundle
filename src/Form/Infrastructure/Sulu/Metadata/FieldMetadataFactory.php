<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Infrastructure\Sulu\Metadata;

use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FieldMetadata;
use Sulu\Bundle\AdminBundle\Metadata\FormMetadata\FormMetadata;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\FieldType\AdminFieldTypeInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeHandlerInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldTypeRegistryInterface;

/**
 * @phpstan-type SuluParam array{name: string, type?: string, value?: mixed}
 * @phpstan-type SuluPropertyMeta array{title?: string}
 * @phpstan-type SuluPropertyConfig array{
 *   name?: string,
 *   type?: string,
 *   colspan?: int,
 *   meta?: SuluPropertyMeta,
 *   visibleCondition?: string,
 *   disabledCondition?: string,
 *   params?: list<SuluParam>,
 *   types?: array<string, array{meta?: SuluPropertyMeta, properties?: list<mixed>}>
 * }
 *
 * @internal
 */
final readonly class FieldMetadataFactory
{
    private PropertyFieldMetadata $properties;

    public function __construct(
        private FieldTypeRegistryInterface $registry,
        private TranslatorInterface $translator,
        private ConditionFieldMetadataFactory $conditionFields,
        private HandlerSettingsMetadata $settings,
    ) {
        $this->properties = new PropertyFieldMetadata($translator);
    }

    public function createFromHandler(string $key, FieldTypeHandlerInterface $handler, string $locale, bool $prefillable = true): FormMetadata
    {
        $fieldType = new FormMetadata();
        $fieldType->setKey($key);
        $fieldType->setTitle(
            $this->translator->trans('yiggle_hive.form.field.type.' . $key, [], 'admin', $locale),
            $locale
        );

        $this->settings->addCommon($fieldType, $handler, $locale);
        $sources = $this->settings->optionSources($handler, $prefillable, $locale);
        foreach ($this->withoutAbsentParts($handler->getSuluProperties(), $key) as $propertyConfig) {
            if ($sources !== [] && ($propertyConfig['name'] ?? null) === 'options') {
                $this->settings->addOptionSource($fieldType, $sources, $locale);
                $propertyConfig['disabledCondition'] = 'optionSource != null && optionSource != ""';
            }
            $this->mapPropertyToMetadata($fieldType, $propertyConfig, $locale);
        }
        $this->settings->addAfterProperties($fieldType, $key, $handler, $locale, $prefillable);

        return $fieldType;
    }

    public function hasKnownAnswers(string $locale): bool
    {
        return $this->settings->hasKnownAnswers($locale);
    }

    /**
     * @param SuluPropertyConfig $config
     */
    public function mapPropertyToMetadata(FormMetadata $parent, array $config, string $locale): void
    {
        $name = $config['name'] ?? null;
        if (! $name) {
            return;
        }

        $field = $this->properties->of((string) $name, $config, $locale);
        if ($field->getType() === 'block' && isset($config['types'])) {
            $this->addBlockTypes($field, (string) $name, $config['types'], $locale);
        }

        $parent->addItem($field);
    }

    /**
     * A registered field type inside a block is built as a field of its own; rows and options get a condition.
     *
     * @param array<string, array{meta?: SuluPropertyMeta, properties?: list<mixed>}> $types
     */
    private function addBlockTypes(FieldMetadata $field, string $name, array $types, string $locale): void
    {
        if ($types !== []) {
            $field->setDefaultType((string) array_key_first($types));
        }

        foreach ($types as $typeName => $typeConfig) {
            $field->addType($this->blockType($name, (string) $typeName, $typeConfig, $locale));
        }
    }

    /**
     * @param array{meta?: SuluPropertyMeta, properties?: list<mixed>} $config
     */
    private function blockType(string $block, string $typeName, array $config, string $locale): FormMetadata
    {
        if (! $this->registry->has($typeName)) {
            $type = $this->createCustomType($typeName, $config, $locale);
            if ($block === 'options') {
                $type->addItem($this->conditionFields->createConditionField('option', $locale));
            }

            return $type;
        }

        $type = $this->createFromHandler($typeName, $this->registry->get($typeName), $locale, $block !== 'rowFields');
        if ($block === 'rowFields') {
            $type->addItem($this->conditionFields->createConditionField('row', $locale));
        }

        return $type;
    }

    /**
     * Also inside blocks.
     *
     * @param array<int, array<string, mixed>> $properties
     * @return array<int, array<string, mixed>>
     */
    private function withoutAbsentParts(array $properties, string $key): array
    {
        $kept = [];
        foreach ($properties as $property) {
            $part = $property[AdminFieldTypeInterface::PART] ?? null;
            if (! \is_string($part) || $this->registry->hasPart($part, $key)) {
                $kept[] = $this->withTypesWithoutAbsentParts($property, $key);
            }
        }

        return $kept;
    }

    /**
     * A property that switches between types keeps, per type, only the parts the field type has.
     *
     * @param array<string, mixed> $property
     *
     * @return array<string, mixed>
     */
    private function withTypesWithoutAbsentParts(array $property, string $key): array
    {
        foreach (\is_array($property['types'] ?? null) ? $property['types'] : [] as $typeName => $type) {
            if (\is_array($type) && \is_array($type['properties'] ?? null)) {
                $property['types'][$typeName]['properties'] = $this->withoutAbsentParts($type['properties'], $key);
            }
        }

        return $property;
    }

    /**
     * @param array{meta?: SuluPropertyMeta, properties?: list<SuluPropertyConfig>} $config
     */
    private function createCustomType(string $key, array $config, string $locale): FormMetadata
    {
        $subType = new FormMetadata();
        $subType->setKey($key);

        $titleKey = $config['meta']['title'] ?? $key;
        $subType->setTitle($this->translator->trans($titleKey, [], 'admin', $locale), $locale);

        foreach (($config['properties'] ?? []) as $subProp) {
            $this->mapPropertyToMetadata($subType, $subProp, $locale);
        }

        return $subType;
    }
}
