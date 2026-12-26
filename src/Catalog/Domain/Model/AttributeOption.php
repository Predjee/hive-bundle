<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A choice a property offers. Created and ordered through its property.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_attribute_options')]
#[ORM\UniqueConstraint(name: 'hive_catalog_attribute_option_code', columns: ['attribute_id', 'code'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_attribute_option_external', columns: ['external_id'])]
final class AttributeOption
{
    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    /**
     * @var Collection<int, AttributeOptionLabel>
     */
    #[ORM\OneToMany(targetEntity: AttributeOptionLabel::class, mappedBy: 'option', cascade: ['persist'], fetch: 'EAGER', orphanRemoval: true)]
    private Collection $labels;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Attribute::class, inversedBy: 'options')]
        #[ORM\JoinColumn(name: 'attribute_id', nullable: false, onDelete: 'CASCADE')]
        private Attribute $attribute,
        #[ORM\Column(length: Code::MAX_LENGTH)]
        private string $code,
        #[ORM\Column(type: 'integer')]
        private int $position,
        Labels $labels,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->labels = new ArrayCollection();
        $this->relabel($labels);
    }

    public function relabel(Labels $labels): void
    {
        if ($labels->all() === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        }
        LabelRows::sync($this->labels, $labels, fn (string $locale, string $label): AttributeOptionLabel => new AttributeOptionLabel($this, $locale, $label));
    }

    public function moveTo(int $position): void
    {
        $this->position = $position;
    }

    public function identifyExternally(?string $externalId): void
    {
        $this->externalId = ExternalId::normalise($externalId);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getAttribute(): Attribute
    {
        return $this->attribute;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getLabels(): Labels
    {
        return LabelRows::labels($this->labels);
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }
}
