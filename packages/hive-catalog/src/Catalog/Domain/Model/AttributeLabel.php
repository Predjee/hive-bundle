<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_attribute_translations')]
final class AttributeLabel implements LabelRow
{
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $help = null;

    public function __construct(
        #[ORM\Id]
        #[ORM\ManyToOne(targetEntity: Attribute::class, inversedBy: 'labels')]
        #[ORM\JoinColumn(name: 'attribute_id', nullable: false, onDelete: 'CASCADE')]
        private Attribute $attribute,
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

    public function explain(?string $help): void
    {
        $this->help = $help;
    }

    public function getHelp(): ?string
    {
        return $this->help;
    }

    public function getAttribute(): Attribute
    {
        return $this->attribute;
    }
}
