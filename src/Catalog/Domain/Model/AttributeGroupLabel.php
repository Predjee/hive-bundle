<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_attribute_group_translations')]
final class AttributeGroupLabel implements LabelRow
{
    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: AttributeGroup::class, inversedBy: 'labels')]
        #[ORM\JoinColumn(name: 'group_id', nullable: false, onDelete: 'CASCADE')]
        private AttributeGroup $group,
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

    public function getGroup(): AttributeGroup
    {
        return $this->group;
    }
}
