<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Website;

use Yiggle\Hive\Catalog\Application\AttributeType\AttributeTypeRegistry;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsksNumberInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Repository\AttributeRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductTypeRepositoryInterface;

/**
 * The properties visitors can filter on, and how.
 *
 * @internal
 */
final readonly class FilterableProperties
{
    public function __construct(
        private AttributeRepositoryInterface $attributes,
        private AttributeTypeRegistry $types,
        private ProductTypeRepositoryInterface $productTypes,
    ) {
    }

    /**
     * @param list<string>|null $offered the filters a page offers, null for every one
     *
     * @return array<string, Attribute> by code
     */
    public function ofKind(FilterKind $kind, ?array $offered = null): array
    {
        return array_filter($this->offered($offered), fn (Attribute $attribute): bool => $this->kind($attribute) === $kind);
    }

    /**
     * @param list<string>|null $offered
     *
     * @return array<string, Attribute> by code, in the order of the setup
     */
    public function offered(?array $offered = null): array
    {
        $found = [];
        foreach ($this->attributes->all() as $attribute) {
            $code = $attribute->getCode()->value;
            if (($offered === null || \in_array($code, $offered, true)) && $this->kind($attribute) !== FilterKind::None) {
                $found[$code] = $attribute;
            }
        }

        return $found;
    }

    public function kind(Attribute $attribute): FilterKind
    {
        return $attribute->getFiltering()->isOn() && $this->types->has($attribute->getType())
            ? $this->types->get($attribute->getType())->filterKind($attribute->getSettings())
            : FilterKind::None;
    }

    public function isHeldBy(Attribute $attribute, string $productTypeId): bool
    {
        return $this->productTypes->get($productTypeId)?->find($attribute) !== null;
    }

    /**
     * Whether visitors can pick one of its numbers, besides narrowing from and to.
     */
    public function asksNumber(Attribute $attribute): bool
    {
        if ($this->kind($attribute) !== FilterKind::Range) {
            return false;
        }
        $type = $this->types->get($attribute->getType());

        return $type instanceof AsksNumberInterface && $type->asksNumber($attribute->getSettings());
    }

    public function spansNumbers(Attribute $attribute): bool
    {
        return $this->asksNumber($attribute) && \count($this->types->get($attribute->getType())->valueParts($attribute->getSettings())) === 2;
    }

    /**
     * How the values visitors choose from are kept: as choices, as yes or no, as numbers or as text.
     */
    public function storage(Attribute $attribute): StorageKind
    {
        return $this->types->get($attribute->getType())->valueParts($attribute->getSettings())[0]->kind;
    }
}
