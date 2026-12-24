<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * What products of this type have: the property `name` always, required and the same for all variants, then the
 * properties an administrator adds, and up to three variant axes.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_types')]
#[ORM\UniqueConstraint(name: 'hive_catalog_product_type_code', columns: ['code'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_product_type_external', columns: ['external_id'])]
final class ProductType
{
    public const int MAX_AXES = ProductTypeAxes::MAX;

    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    #[ORM\Column(name: 'low_stock_at', type: Types::INTEGER, nullable: true)]
    private ?int $lowStockAt = null;

    /**
     * @var Collection<int, ProductTypeLabel>
     */
    #[ORM\OneToMany(targetEntity: ProductTypeLabel::class, mappedBy: 'productType', cascade: ['persist'], orphanRemoval: true)]
    private Collection $labels;

    /**
     * @var Collection<int, ProductTypeAttribute>
     */
    #[ORM\OneToMany(targetEntity: ProductTypeAttribute::class, mappedBy: 'productType', cascade: ['persist'], orphanRemoval: true)]
    private Collection $attributes;

    private function __construct(
        #[ORM\Column(length: Code::MAX_LENGTH)]
        private string $code,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->labels = new ArrayCollection();
        $this->attributes = new ArrayCollection();
    }

    public static function define(Code $code, Labels $labels, Attribute $name): self
    {
        if (! $name->isName()) {
            throw new \InvalidArgumentException('A product type starts with the property "name".');
        }
        $type = new self($code->value);
        $type->relabel($labels);
        $type->attributes->add(new ProductTypeAttribute($type, $name, 0, true, AttributeMode::Shared));

        return $type;
    }

    public function relabel(Labels $labels): void
    {
        if ($labels->all() === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        }
        LabelRows::sync($this->labels, $labels, fn (string $locale, string $label): ProductTypeLabel => new ProductTypeLabel($this, $locale, $label));
    }

    /**
     * Adds the property at the end, or changes how this type uses it.
     */
    public function include(Attribute $attribute, AttributeMode $mode, bool $required): void
    {
        if ($attribute->isName() && ($mode !== AttributeMode::Shared || ! $required)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.name_is_fixed');
        }
        $existing = $this->find($attribute);
        if ($existing instanceof ProductTypeAttribute) {
            $existing->change($mode, $required);

            return;
        }
        $this->attributes->add(new ProductTypeAttribute($this, $attribute, $this->attributes->count(), $required, $mode));
    }

    public function exclude(Attribute $attribute): void
    {
        if ($attribute->isName()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.name_is_fixed');
        }
        $existing = $this->find($attribute);
        if ($existing instanceof ProductTypeAttribute) {
            $this->attributes->removeElement($existing);
            ProductTypeAxes::set(array_values($this->attributes->toArray()), $this->getAxes());
        }
    }

    /**
     * @param list<string> $attributeIds the properties in their new order; `name` stays first
     */
    public function order(array $attributeIds): void
    {
        $order = array_flip($attributeIds);
        $links = $this->getAttributes();
        usort($links, static fn (ProductTypeAttribute $a, ProductTypeAttribute $b): int => [! $a->getAttribute()->isName(), $order[$a->getAttribute()->getId()] ?? \PHP_INT_MAX, $a->getPosition()]
            <=> [! $b->getAttribute()->isName(), $order[$b->getAttribute()->getId()] ?? \PHP_INT_MAX, $b->getPosition()]);
        foreach ($links as $position => $link) {
            $link->moveTo($position);
        }
    }

    /**
     * @param list<Attribute> $axes properties this type already has, set per variant, in axis order
     */
    public function varyIn(array $axes): void
    {
        ProductTypeAxes::set(array_values($this->attributes->toArray()), array_map(fn (Attribute $axis): ProductTypeAttribute => $this->find($axis) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.axis_not_in_type'), $axes));
    }

    /**
     * @param array<string, Attribute> $roles role value => property this type has; a role left out goes
     *
     * @throws CatalogRuleViolation
     */
    public function assignRoles(array $roles): void
    {
        foreach ($this->attributes as $link) {
            $link->give(null);
        }
        foreach ($roles as $role => $attribute) {
            $link = $this->find($attribute) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.property_not_in_type');
            $link->give(AttributeRole::from($role));
        }
    }

    public function withRole(AttributeRole $role): ?Attribute
    {
        foreach ($this->attributes as $link) {
            if ($link->getRole() === $role) {
                return $link->getAttribute();
            }
        }

        return null;
    }

    /**
     * Products of this type with this many units or fewer left are marked as running low; null never marks them.
     *
     * @throws CatalogRuleViolation
     */
    public function markLowStockAt(?int $units): void
    {
        $this->lowStockAt = $units === null || $units >= 0 ? $units : throw CatalogRuleViolation::at('lowStockAt', 'yiggle_hive.catalog.error.stock_below_zero');
    }

    public function getLowStockAt(): ?int
    {
        return $this->lowStockAt;
    }

    public function identifyExternally(?string $externalId): void
    {
        $this->externalId = ExternalId::normalise($externalId);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): Code
    {
        return Code::of($this->code);
    }

    public function getLabels(): Labels
    {
        return LabelRows::labels($this->labels);
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    /**
     * @return list<ProductTypeAttribute> in order
     */
    public function getAttributes(): array
    {
        $links = $this->attributes->toArray();
        usort($links, static fn (ProductTypeAttribute $a, ProductTypeAttribute $b): int => $a->getPosition() <=> $b->getPosition());

        return $links;
    }

    /**
     * @return list<ProductTypeAttribute> in axis order
     */
    public function getAxes(): array
    {
        return ProductTypeAxes::of(array_values($this->attributes->toArray()));
    }

    public function hasVariants(): bool
    {
        return $this->getAxes() !== [];
    }

    public function productLevel(): ProductLevel
    {
        return $this->hasVariants() ? ProductLevel::ProductWithVariants : ProductLevel::Product;
    }

    /**
     * Whether a value of the property may be set at this level, in this locale.
     *
     * @throws CatalogRuleViolation
     */
    public function guardValue(Attribute $attribute, ProductLevel $level, string $locale): void
    {
        $link = $this->find($attribute) ?? throw CatalogRuleViolation::because('yiggle_hive.catalog.error.property_not_in_type');
        if (! $link->getMode()->isSetOn($level)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.value_not_here');
        }
        if ($attribute->isTranslatable() === ($locale === ValueKey::ALL_LOCALES)) {
            throw new \InvalidArgumentException(\sprintf('Property "%s" takes its value %s.', $attribute->getCode(), $attribute->isTranslatable() ? 'per locale' : 'for all locales'));
        }
    }

    public function find(Attribute $attribute): ?ProductTypeAttribute
    {
        foreach ($this->attributes as $link) {
            if ($link->getAttribute() === $attribute) {
                return $link;
            }
        }

        return null;
    }
}
