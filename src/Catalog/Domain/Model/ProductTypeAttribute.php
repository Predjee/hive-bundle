<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A property as one product type uses it: its place, whether it is required, its mode and whether it is an axis.
 * Changed through its product type.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_type_attributes')]
final class ProductTypeAttribute
{
    #[ORM\Column(name: 'axis_position', type: Types::SMALLINT, nullable: true)]
    private ?int $axisPosition = null;

    #[ORM\Column(length: 20, nullable: true, enumType: AttributeRole::class)]
    private ?AttributeRole $role = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: ProductType::class, inversedBy: 'attributes')]
        #[ORM\JoinColumn(name: 'product_type_id', nullable: false, onDelete: 'CASCADE')]
        private ProductType $productType,
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Attribute::class)]
        #[ORM\JoinColumn(name: 'attribute_id', nullable: false, onDelete: 'RESTRICT')]
        private Attribute $attribute,
        #[ORM\Column(type: Types::INTEGER)]
        private int $position,
        #[ORM\Column(type: Types::BOOLEAN)]
        private bool $required,
        #[ORM\Column(length: 20, enumType: AttributeMode::class)]
        private AttributeMode $mode,
    ) {
    }

    public function change(AttributeMode $mode, bool $required): void
    {
        if ($this->axisPosition !== null && $mode !== AttributeMode::PerVariant) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.axis_must_be_per_variant');
        }
        $this->mode = $mode;
        $this->required = $required;
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }

    public function makeAxis(?int $axisPosition): void
    {
        if ($axisPosition !== null && $this->mode !== AttributeMode::PerVariant) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.axis_must_be_per_variant');
        }
        $this->axisPosition = $axisPosition;
    }

    public function give(?AttributeRole $role): void
    {
        if ($role !== null && ! \in_array($this->attribute->getType(), $role->types(), true)) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.role_not_for_kind');
        }
        $this->role = $role;
    }

    public function getRole(): ?AttributeRole
    {
        return $this->role;
    }

    public function getProductType(): ProductType
    {
        return $this->productType;
    }

    public function getAttribute(): Attribute
    {
        return $this->attribute;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getMode(): AttributeMode
    {
        return $this->mode;
    }

    public function getAxisPosition(): ?int
    {
        return $this->axisPosition;
    }

    public function isAxis(): bool
    {
        return $this->axisPosition !== null;
    }
}
