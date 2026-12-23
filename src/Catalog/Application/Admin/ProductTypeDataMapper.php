<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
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
    ) {
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function create(AdminInput $input): ProductType
    {
        $labels = Labels::required($input->labels('label', Labels::of([]))->all());
        $code = CodeInput::new($input, $labels, fn (string $code): bool => $this->productTypes->getByCode($code) instanceof ProductType);
        $name = $this->attributes->getByCode(Attribute::NAME) ?? throw CatalogItemNotFound::of('property', Attribute::NAME);
        $productType = ProductType::define($code, $labels, $name);
        $this->apply($productType, $input);

        return $productType;
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function apply(ProductType $productType, AdminInput $input): void
    {
        $productType->relabel($input->labels('label', $productType->getLabels()));
        if ($input->has('attributes')) {
            $this->applyAttributes($productType, $input->array('attributes'));
        }
        if ($input->has('axes')) {
            $productType->varyIn(array_map($this->axis(...), array_values($input->array('axes'))));
        }
        if ($input->has('externalId')) {
            $productType->identifyExternally($input->string('externalId'));
        }
    }

    /**
     * @param array<array-key, mixed> $rows each `{attribute, mode, required}`, in order
     */
    private function applyAttributes(ProductType $productType, array $rows): void
    {
        $kept = [];
        foreach ($rows as $row) {
            $row = AdminInput::of(\is_array($row) ? $row : [], '');
            $attribute = $this->attribute($row->string('attribute'));
            $mode = AttributeMode::tryFrom((string) $row->string('mode')) ?? AttributeMode::Shared;
            $productType->include($attribute, $mode, $attribute->isName() || $row->bool('required'));
            $kept[] = $attribute->getId();
        }
        foreach ($productType->getAttributes() as $link) {
            if (! $link->getAttribute()->isName() && ! \in_array($link->getAttribute()->getId(), $kept, true)) {
                $productType->exclude($link->getAttribute());
            }
        }
        $productType->order($kept);
    }

    private function axis(mixed $id): Attribute
    {
        $attribute = $this->attribute(\is_string($id) ? $id : null);
        if (! $this->types->get($attribute->getType())->canBeAxis()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.cannot_be_axis', [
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
