<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_product_type_translations')]
final class ProductTypeLabel implements LabelRow
{
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: ProductType::class, inversedBy: 'labels')]
        #[ORM\JoinColumn(name: 'product_type_id', nullable: false, onDelete: 'CASCADE')]
        private ProductType $productType,
        #[ORM\Id]
        #[ORM\Column(length: 15)]
        private string $locale,
        #[ORM\Column(length: Labels::MAX_LENGTH)]
        private string $label,
    ) {
    }

    #[\Override]
    public function getLocale(): string
    {
        return $this->locale;
    }

    #[\Override]
    public function getLabel(): string
    {
        return $this->label;
    }

    #[\Override]
    public function rewrite(string $label): void
    {
        $this->label = $label;
    }

    public function getProductType(): ProductType
    {
        return $this->productType;
    }
}
