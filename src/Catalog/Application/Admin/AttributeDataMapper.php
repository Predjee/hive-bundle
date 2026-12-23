<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeTypeInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeGroupRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;

/**
 * Turns the property form into changes, after its type has checked what it can: settings, uniqueness, filtering and
 * choices.
 *
 * @internal
 */
final readonly class AttributeDataMapper
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeGroupRepositoryInterface $groups,
        private AttributeTypeRegistry $types,
        private AttributeChoicesMapper $choices,
        private CatalogUsageInterface $usage,
    ) {
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function create(AdminInput $input): Attribute
    {
        $labels = Labels::required($input->labels('label', Labels::of([]))->all());
        $code = CodeInput::new($input, $labels, fn (string $code): bool => $this->attributes->getByCode($code) instanceof Attribute);
        $typeKey = $input->string('type') ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.type_required');
        $type = $this->types->get($typeKey);
        $attribute = Attribute::define($code, $typeKey, $this->group($input), $labels, $type->normaliseSettings($input->array('settings')), $input->bool('translatable'));
        $this->apply($attribute, $input);

        return $attribute;
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function apply(Attribute $attribute, AdminInput $input): void
    {
        $attribute->relabel($input->labels('label', $attribute->getLabels()), $input->labels('help', $attribute->getHelp(), 2000));
        if ($input->has('group') || $input->has('position')) {
            $attribute->placeIn($this->group($input, $attribute->getGroup()), (int) ($input->string('position') ?? $attribute->getPosition()));
        }
        $type = $this->changeType($attribute, $input);
        if ($input->has('translatable') && $input->bool('translatable') !== $attribute->isTranslatable()) {
            $this->guardNoValues($attribute);
            $attribute->makeTranslatable($input->bool('translatable'));
        }
        $this->applyRules($attribute, $type, $input);
        if ($input->has('externalId')) {
            $attribute->identifyExternally($input->string('externalId'));
        }
        if ($type->usesChoices() && $input->has('choices')) {
            $this->choices->apply($attribute, $input);
        }
    }

    private function changeType(Attribute $attribute, AdminInput $input): AttributeTypeInterface
    {
        $typeKey = $input->string('type') ?? $attribute->getType();
        $type = $this->types->get($typeKey);
        if ($typeKey === $attribute->getType() && ! $input->has('settings')) {
            return $type;
        }
        $settings = $type->normaliseSettings($input->array('settings'));
        $changesMeaning = $typeKey !== $attribute->getType()
            || array_any($type->fixedSettings(), static fn (string $key): bool => ($settings->toArray()[$key] ?? null) !== ($attribute->getSettings()->toArray()[$key] ?? null));
        if ($changesMeaning) {
            $this->guardNoValues($attribute);
        }
        $attribute->changeType($typeKey, $settings);

        return $type;
    }

    /**
     * What stored values mean cannot change under them.
     *
     * @throws CatalogRuleViolation
     */
    private function guardNoValues(Attribute $attribute): void
    {
        $count = $this->usage->productsWithValuesFor($attribute);
        if ($count > 0) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.property_has_values', [
                '{count}' => $count,
            ]);
        }
    }

    private function applyRules(Attribute $attribute, AttributeTypeInterface $type, AdminInput $input): void
    {
        $unique = $input->bool('uniqueValues', $attribute->hasUniqueValues());
        if ($unique && ! $type->canBeUnique()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.cannot_be_unique');
        }
        $attribute->requireUniqueValues($unique);

        $filterable = $input->bool('filterable', $attribute->isFilterable());
        if ($filterable && $type->filterKind($attribute->getSettings()) === FilterKind::None) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.cannot_be_filtered');
        }
        $attribute->makeFilterable($filterable);
    }

    private function group(AdminInput $input, ?AttributeGroup $current = null): AttributeGroup
    {
        $id = $input->string('group');
        if ($id === null) {
            return $current ?? $this->groups->getByCode(AttributeGroup::GENERAL) ?? throw CatalogItemNotFound::of('tab', AttributeGroup::GENERAL);
        }

        return $this->groups->get($id) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_tab');
    }
}
