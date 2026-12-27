<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * A product of one type, with its variants, its values and its article numbers: one aggregate, so a save writes all
 * of it in one flush and the rules of its type hold for every value.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_products')]
#[ORM\Index(name: 'hive_catalog_product_type_enabled', columns: ['product_type_id', 'enabled'])]
#[ORM\Index(name: 'hive_catalog_product_source', columns: ['source'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_product_external', columns: ['external_id'])]
final class Product
{
    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(length: Sku::MAX_LENGTH, nullable: true)]
    private ?string $sku = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $enabled = true;

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    #[ORM\Embedded(class: ProductOrigin::class, columnPrefix: false)]
    private ProductOrigin $origin;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'changed_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $changedAt;

    /**
     * @var Collection<int, Variant>
     */
    #[ORM\OneToMany(targetEntity: Variant::class, mappedBy: 'product', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'position' => 'ASC',
    ])]
    private Collection $variants;

    /**
     * @var Collection<int, ValueRow>
     */
    #[ORM\OneToMany(targetEntity: ValueRow::class, mappedBy: 'product', cascade: ['persist'], orphanRemoval: true)]
    private Collection $values;

    /**
     * @var Collection<int, SkuClaim>
     */
    #[ORM\OneToMany(targetEntity: SkuClaim::class, mappedBy: 'product', cascade: ['persist'], orphanRemoval: true)]
    private Collection $skuClaims;

    private function __construct(
        #[ORM\ManyToOne(targetEntity: ProductType::class)]
        #[ORM\JoinColumn(name: 'product_type_id', nullable: false, onDelete: 'RESTRICT')]
        private ProductType $productType,
        \DateTimeImmutable $now,
        ?string $id,
    ) {
        $this->id = $id ?? Uuid::v7()->toRfc4122();
        $this->createdAt = $this->changedAt = $now;
        $this->origin = ProductOrigin::here();
        $this->variants = new ArrayCollection();
        $this->values = new ArrayCollection();
        $this->skuClaims = new ArrayCollection();
    }

    /**
     * @param string|null $id kept when a removed product is restored, so what pointed to it finds it again
     */
    public static function create(ProductType $productType, \DateTimeImmutable $now, ?string $id = null): self
    {
        return new self($productType, $now, $id);
    }

    /**
     * A product without variants is sold itself and needs an article number; one with variants may have a model
     * number.
     *
     * @throws CatalogRuleViolation
     */
    public function identify(?Sku $sku, ?string $externalId): void
    {
        if ($sku === null && ! $this->productType->hasVariants()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.sku_required');
        }
        $this->sku = $sku?->value;
        $this->externalId = ExternalId::normalise($externalId);
    }

    public function enable(bool $enabled): void
    {
        $this->enabled = $enabled;
    }

    /**
     * @param list<string> $axisValues the variant's value per axis of the type, in axis order
     *
     * @throws CatalogRuleViolation
     */
    public function addVariant(array $axisValues, \DateTimeImmutable $now, ?string $id = null): Variant
    {
        if (! $this->productType->hasVariants()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.no_variants');
        }
        $this->origin->guard(ProductOrigin::VARIANTS);
        $variant = new Variant($this, $this->freeAxisKey($axisValues, null), $now, $id);
        $variant->moveTo($this->variants->count());
        $this->variants->add($variant);

        return $variant;
    }

    /**
     * @param list<string> $axisValues
     *
     * @throws CatalogRuleViolation
     */
    public function reaxis(Variant $variant, array $axisValues): void
    {
        $variant->reaxis($this->freeAxisKey($axisValues, $variant));
    }

    public function removeVariant(Variant $variant): void
    {
        $this->origin->guard(ProductOrigin::VARIANTS);
        foreach ($this->values->toArray() as $row) {
            if ($row->getVariant() === $variant) {
                $this->values->removeElement($row);
            }
        }
        $this->variants->removeElement($variant);
    }

    /**
     * Replaces the value of a property for the product (`$variant` null) or a variant, in one locale.
     *
     * @param list<ValuePart>                 $parts  the property type's parts, in which the value is stored
     * @param \Closure(string): AttributeOption $option the property's choice with this id
     *
     * @throws CatalogRuleViolation
     */
    public function setValue(?Variant $variant, Attribute $attribute, string $locale, AttributeValue $value, array $parts, \Closure $option): void
    {
        $this->productType->guardValue($attribute, $variant === null ? $this->productType->productLevel() : ProductLevel::Variant, $locale);
        $key = new ValueKey($variant?->getId() ?? $this->id, $attribute->getId(), $locale);
        ValueRows::replace($this->values, $key, $value, $parts, fn (string $part, int $position): ValueRow => new ValueRow($this, $variant, $key, $attribute, $part, $position), $option);
    }

    /**
     * @param list<ValuePart> $parts
     */
    public function valueOf(?Variant $variant, Attribute $attribute, string $locale, array $parts): AttributeValue
    {
        return ValueRows::read($this->values, new ValueKey($variant?->getId() ?? $this->id, $attribute->getId(), $locale), $parts);
    }

    /**
     * @throws CatalogRuleViolation
     */
    public function guardUniqueAmongVariants(Attribute $attribute): void
    {
        if ($attribute->hasUniqueValues() && ValueRows::repeats($this->values, $attribute)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.value_repeated', [
                '{property}' => $attribute->getLabels()->first(),
            ]);
        }
    }

    public function touch(\DateTimeImmutable $now): void
    {
        $this->changedAt = $now;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function comeFrom(ProductOrigin $origin): void
    {
        $this->origin = $origin;
    }

    public function getOrigin(): ProductOrigin
    {
        return $this->origin;
    }

    public function getProductType(): ProductType
    {
        return $this->productType;
    }

    public function getSku(): ?string
    {
        return $this->sku;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function getChangedAt(): \DateTimeImmutable
    {
        return $this->changedAt;
    }

    /**
     * @return list<Variant> in order
     */
    public function getVariants(): array
    {
        $variants = $this->variants->toArray();
        usort($variants, static fn (Variant $a, Variant $b): int => $a->getPosition() <=> $b->getPosition());

        return $variants;
    }

    /**
     * @param list<string> $axisValues
     *
     * @throws CatalogRuleViolation
     */
    private function freeAxisKey(array $axisValues, ?Variant $self): string
    {
        return AxisKey::free($this->productType, $axisValues, $this->variants->filter(static fn (Variant $variant): bool => $variant !== $self)->toArray());
    }

    /**
     * Claims the article numbers of the product and its variants once a save has set them all, so a number that moves
     * from one item to another keeps its row.
     *
     * @throws CatalogRuleViolation
     */
    public function settleSkus(): void
    {
        SkuClaims::sync($this->skuClaims, SkuClaims::wanted($this->id, $this->sku, $this->variants->toArray()), fn (string $sku, string $owner): SkuClaim => new SkuClaim($sku, $this, $owner));
    }
}
