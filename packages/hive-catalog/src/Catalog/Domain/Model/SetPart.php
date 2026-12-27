<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * What is in a set: so many units of another item. The set is a product or a variant with a price of its own; its stock follows from its parts.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_set_parts')]
#[ORM\Index(name: 'hive_catalog_set_parts_part', columns: ['part_id'])]
final class SetPart
{
    public const int MOST_UNITS = 999;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'set_id', length: 36)]
        private string $setId,
        #[ORM\Id]
        #[ORM\Column(name: 'part_id', length: 36)]
        private string $partId,
        #[ORM\ManyToOne(targetEntity: Product::class)]
        #[ORM\JoinColumn(name: 'product_id', nullable: false, onDelete: 'CASCADE')]
        private Product $product,
        #[ORM\Column(name: 'units', type: 'integer')]
        private int $units,
        #[ORM\Column(name: 'position', type: 'integer')]
        private int $position,
    ) {
    }

    public function getSetId(): string
    {
        return $this->setId;
    }

    public function getPartId(): string
    {
        return $this->partId;
    }

    /**
     * The product the set is, or is a variant of.
     */
    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function place(int $units, int $position): void
    {
        $this->units = $units;
        $this->position = $position;
    }
}
