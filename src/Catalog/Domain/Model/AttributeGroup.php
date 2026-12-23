<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A tab of the product form; holds properties in order.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_attribute_groups')]
#[ORM\UniqueConstraint(name: 'hive_catalog_attribute_group_code', columns: ['code'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_attribute_group_external', columns: ['external_id'])]
final class AttributeGroup
{
    public const string GENERAL = 'general';

    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(length: Code::MAX_LENGTH)]
    private string $code;

    #[ORM\Column(type: 'integer')]
    private int $position = 0;

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    /**
     * @var Collection<int, AttributeGroupLabel>
     */
    #[ORM\OneToMany(targetEntity: AttributeGroupLabel::class, mappedBy: 'group', cascade: ['persist'], orphanRemoval: true)]
    private Collection $labels;

    private function __construct(Code $code, ?string $id = null)
    {
        $this->id = $id ?? Uuid::v7()->toRfc4122();
        $this->code = $code->value;
        $this->labels = new ArrayCollection();
    }

    public static function create(Code $code, Labels $labels, int $position = 0): self
    {
        $group = new self($code);
        $group->relabel($labels);
        $group->moveTo($position);

        return $group;
    }

    public function relabel(Labels $labels): void
    {
        if ($labels->all() === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        }
        LabelRows::sync($this->labels, $labels, fn (string $locale, string $label): AttributeGroupLabel => new AttributeGroupLabel($this, $locale, $label));
    }

    public function moveTo(int $position): void
    {
        $this->position = max(0, $position);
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

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function isGeneral(): bool
    {
        return $this->code === self::GENERAL;
    }
}
