<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeAttributeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeRolesInput;
use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Application\Product\ChangeFields;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\AttributeRole;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ProductTypeAttribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * Turns the product type form into changes: its properties in order with their mode and required flag, and its axes.
 *
 * @internal
 */
final readonly class ProductTypeDataMapper
{
    public function __construct(
        private ProductTypeRepositoryInterface $productTypes,
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
        private CatalogUsageInterface $usage,
        private CatalogBasics $basics,
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(ProductTypeInput $input, ProductTypeRolesInput $roles, string $locale): ProductType
    {
        $labels = SetupFields::label(Labels::of([]), $locale, $input->label, 'label');
        $code = Code::chosen($input->code, $labels, fn (string $code): bool => $this->productTypes->getByCode($code) instanceof ProductType);
        $name = $this->basics->name();
        $productType = ProductType::define($code, $labels, $name);
        $this->apply($productType, $input, $roles, $locale);
        $this->startWithBasics($productType);

        return $productType;
    }

    /**
     * A new type shows pictures and a description on its product page: the properties the editor gave those roles,
     * else the catalogue's own, which the editor may take out of the type later.
     *
     * @throws CatalogRuleViolation
     */
    private function startWithBasics(ProductType $productType): void
    {
        $basics = [
            AttributeRole::Description->value => $this->basics->description(...),
            AttributeRole::Image->value => $this->basics->pictures(...),
        ];
        $roles = [];
        foreach (AttributeRole::cases() as $role) {
            $holder = $productType->withRole($role);
            if ($holder !== null) {
                $roles[$role->value] = $holder;
            }
        }
        foreach ($basics as $value => $basic) {
            $role = AttributeRole::from($value);
            $holder = $productType->withRole($role) ?? $basic();
            // A host's own property with the basic's code but another kind is left out.
            if (! $role->fits($holder->getType())) {
                continue;
            }
            if ($productType->find($holder) === null) {
                $productType->include($holder, AttributeMode::Shared, false);
            }
            $roles[$value] = $holder;
        }
        $productType->assignRoles($roles);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(ProductType $productType, ProductTypeInput $input, ProductTypeRolesInput $roles, string $locale): void
    {
        $productType->relabel(SetupFields::label($productType->getLabels(), $locale, $input->label, 'label'));
        if ($input->attributes !== null) {
            $this->applyAttributes($productType, $input->attributes);
        }
        if ($input->axes !== null) {
            $this->varyIn($productType, array_map($this->axis(...), $input->axes));
        }
        $productType->assignRoles(array_map($this->attribute(...), $roles->roles()));
        // The setup form always sends the whole type, and Sulu leaves an emptied number out: missing is empty.
        $productType->markLowStockAt(ChangeFields::count([
            'lowStockAt' => $input->lowStockAt,
        ], 'lowStockAt'));
        if (SetupFields::given($input->externalId)) {
            $productType->identifyExternally(SetupFields::text($input->externalId));
        }
    }

    /**
     * @param list<ProductTypeAttributeInput> $rows in order
     */
    private function applyAttributes(ProductType $productType, array $rows): void
    {
        $kept = [];
        foreach ($rows as $row) {
            $attribute = $this->attribute($row->attribute);
            $this->guardMode($productType, $attribute, $row->mode);
            $productType->include($attribute, $row->mode, $attribute->isName() || $row->required);
            $kept[$attribute->getId()] = true;
        }
        foreach ($productType->getAttributes() as $link) {
            if (! $link->getAttribute()->isName() && ! isset($kept[$link->getAttribute()->getId()])) {
                $this->guardNoValues($productType, $link->getAttribute());
                $productType->exclude($link->getAttribute());
            }
        }
        $productType->order(array_keys($kept));
    }

    /**
     * Variants are made from the axes, so they stay while the type has products.
     *
     * @param list<Attribute> $axes
     */
    private function varyIn(ProductType $productType, array $axes): void
    {
        $current = array_map(static fn (ProductTypeAttribute $link): Attribute => $link->getAttribute(), $productType->getAxes());
        if ($current !== $axes && $this->usage->productsOf($productType) > 0) {
            throw CatalogRuleViolation::at('axes', 'yiggle_hive.catalog.error.axes_fixed');
        }
        $productType->varyIn($axes);
    }

    private function guardMode(ProductType $productType, Attribute $attribute, AttributeMode $mode): void
    {
        $link = $productType->find($attribute);
        if ($link !== null && $link->getMode() !== $mode) {
            $this->guardNoValues($productType, $attribute);
        }
    }

    private function guardNoValues(ProductType $productType, Attribute $attribute): void
    {
        $count = $this->usage->productsWithValuesFor($attribute, $productType);
        if ($count > 0) {
            throw CatalogRuleViolation::at('attributes', 'yiggle_hive.catalog.error.property_has_values', [
                '{count}' => $count,
            ]);
        }
    }

    private function axis(string $id): Attribute
    {
        $attribute = $this->attribute($id);
        if (! $this->types->get($attribute->getType())->canBeAxis() || $attribute->isTranslatable()) {
            throw CatalogRuleViolation::at('axes', 'yiggle_hive.catalog.error.cannot_be_axis', [
                '{property}' => $attribute->getLabels()->first(),
            ]);
        }

        return $attribute;
    }

    private function attribute(?string $id): Attribute
    {
        return ($id === null ? null : $this->attributes->get($id)) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.unknown_property');
    }
}
