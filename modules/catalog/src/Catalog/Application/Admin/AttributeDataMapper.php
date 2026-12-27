<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeBehaviourInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeFilteringInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\AttributeInput;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Fit\FitProperties;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeTypeInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeGroup;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\FilterDisplay;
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
        private CatalogBasics $basics,
    ) {
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function create(AttributeInput $input, AttributeBehaviourInput $behaviour, AttributeFilteringInput $filtering, string $locale): Attribute
    {
        $labels = SetupFields::label(Labels::of([]), $locale, $input->label, 'label');
        $code = Code::chosen($input->code, $labels, fn (string $code): bool => $this->attributes->getByCode($code) instanceof Attribute);
        $typeKey = SetupFields::text($input->type) ?? throw CatalogRuleViolation::at('type', 'yiggle_hive.catalog.error.type_required');
        $type = $this->types->get($typeKey);
        $attribute = Attribute::define($code, $typeKey, $this->group($input), $labels, $type->normaliseSettings($behaviour->settings ?? []), $behaviour->translatable ?? false);
        $this->apply($attribute, $input, $behaviour, $filtering, $locale);

        return $attribute;
    }

    /**
     * @throws CatalogRuleViolation|InvalidAttributeInput
     */
    public function apply(Attribute $attribute, AttributeInput $input, AttributeBehaviourInput $behaviour, AttributeFilteringInput $filtering, string $locale): void
    {
        $attribute->relabel(
            SetupFields::label($attribute->getLabels(), $locale, $input->label, 'label'),
            SetupFields::label($attribute->getHelp(), $locale, $input->help, 'help', false, 2000),
        );
        if ($input->group !== null || $input->position !== null) {
            $attribute->placeIn($this->group($input, $attribute->getGroup()), $input->position ?? $attribute->getPosition());
        }
        $type = $this->changeType($attribute, $input->type, $behaviour->settings);
        if ($behaviour->translatable !== null && $behaviour->translatable !== $attribute->isTranslatable()) {
            $this->guardNoValues($attribute, 'translatable');
            $attribute->makeTranslatable($behaviour->translatable);
        }
        $this->applyRules($attribute, $type, $behaviour);
        $this->applyFiltering($attribute, $type, $filtering);
        if (SetupFields::given($behaviour->externalId)) {
            $attribute->identifyExternally(SetupFields::text($behaviour->externalId));
        }
        if ($type->usesChoices() && $behaviour->choices !== null) {
            $this->choices->apply($attribute, $behaviour->choices, $locale);
        }
    }

    /**
     * @param array<string, mixed>|null $entered null keeps the settings there are
     */
    private function changeType(Attribute $attribute, ?string $typeKey, ?array $entered): AttributeTypeInterface
    {
        $typeKey = SetupFields::text($typeKey) ?? $attribute->getType();
        $type = $this->types->get($typeKey);
        if ($typeKey === $attribute->getType() && $entered === null) {
            return $type;
        }
        $settings = $type->normaliseSettings($entered ?? []);
        $changesMeaning = $typeKey !== $attribute->getType()
            || array_any($type->fixedSettings(), static fn (string $key): bool => ($settings->toArray()[$key] ?? null) !== ($attribute->getSettings()->toArray()[$key] ?? null));
        if ($changesMeaning) {
            $this->guardNoValues($attribute, 'type');
        }
        $attribute->changeType($typeKey, $settings);

        return $type;
    }

    /**
     * What stored values mean cannot change under them.
     *
     * @throws CatalogRuleViolation
     */
    private function guardNoValues(Attribute $attribute, string $property): void
    {
        $count = $this->usage->productsWithValuesFor($attribute);
        if ($count > 0) {
            throw CatalogRuleViolation::at($property, 'yiggle_hive.catalog.error.property_has_values', [
                '{count}' => $count,
            ]);
        }
    }

    private function applyRules(Attribute $attribute, AttributeTypeInterface $type, AttributeBehaviourInput $behaviour): void
    {
        $unique = $behaviour->uniqueValues ?? $attribute->hasUniqueValues();
        if ($unique && ! $type->canBeUnique()) {
            throw CatalogRuleViolation::at('uniqueValues', 'yiggle_hive.catalog.error.cannot_be_unique');
        }
        $attribute->requireUniqueValues($unique);
    }

    private function applyFiltering(Attribute $attribute, AttributeTypeInterface $type, AttributeFilteringInput $filtering): void
    {
        $filterable = $filtering->filterable ?? $attribute->getFiltering()->isOn();
        if ($filterable && $type->filterKind($attribute->getSettings()) === FilterKind::None) {
            throw CatalogRuleViolation::at('filterable', 'yiggle_hive.catalog.error.cannot_be_filtered');
        }
        if ($filterable && $type->filterKind($attribute->getSettings()) === FilterKind::Fit && $attribute->getSettings()->strings(FitProperties::PRODUCT_TYPES) === []) {
            throw CatalogRuleViolation::at(AttributeFormData::settingField($attribute->getType(), FitProperties::PRODUCT_TYPES), 'yiggle_hive.catalog.error.fit_needs_type');
        }
        $display = $filtering->filterDisplay === null || $filtering->filterDisplay === ''
            ? $attribute->getFiltering()->display()
            : FilterDisplay::tryFrom($filtering->filterDisplay) ?? throw CatalogRuleViolation::at('filterDisplay', 'yiggle_hive.catalog.error.unknown_filter_display');
        $attribute->filter($attribute->getFiltering()->withFilterable($filterable)->withDisplay($display)->withShown($filtering->shownToVisitors ?? $attribute->getFiltering()->isShown()));
    }

    private function group(AttributeInput $input, ?AttributeGroup $current = null): AttributeGroup
    {
        $id = SetupFields::text($input->group);
        if ($id === null) {
            return $current ?? $this->basics->general();
        }

        return $this->groups->get($id) ?? throw CatalogRuleViolation::at('group', 'yiggle_hive.catalog.error.unknown_tab');
    }
}
