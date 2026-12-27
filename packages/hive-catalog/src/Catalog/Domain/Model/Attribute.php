<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;

/**
 * A property products can have. Its code never changes; the property `name` is part of every product type and keeps
 * its kind. What its type allows is checked before a change reaches it, as the type is a service.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_catalog_attributes')]
#[ORM\UniqueConstraint(name: 'hive_catalog_attribute_code', columns: ['code'])]
#[ORM\UniqueConstraint(name: 'hive_catalog_attribute_external', columns: ['external_id'])]
final class Attribute
{
    public const string NAME = 'name';

    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    #[ORM\Column(type: Types::INTEGER)]
    private int $position = 0;

    #[ORM\Column(name: 'unique_values', type: Types::BOOLEAN)]
    private bool $uniqueValues = false;

    #[ORM\Embedded(class: AttributeFiltering::class, columnPrefix: false)]
    private AttributeFiltering $filtering;

    /**
     * @var array<string, scalar|list<scalar>>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $settings = [];

    #[ORM\Column(name: 'external_id', length: 255, nullable: true)]
    private ?string $externalId = null;

    /**
     * @var Collection<int, AttributeLabel>
     */
    #[ORM\OneToMany(targetEntity: AttributeLabel::class, mappedBy: 'attribute', cascade: ['persist'], orphanRemoval: true)]
    private Collection $labels;

    /**
     * @var Collection<int, AttributeOption>
     */
    #[ORM\OneToMany(targetEntity: AttributeOption::class, mappedBy: 'attribute', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'position' => 'ASC',
    ])]
    private Collection $options;

    private function __construct(
        #[ORM\Column(length: Code::MAX_LENGTH)]
        private string $code,
        #[ORM\Column(length: 40)]
        private string $type,
        #[ORM\ManyToOne(targetEntity: AttributeGroup::class)]
        #[ORM\JoinColumn(name: 'group_id', nullable: false, onDelete: 'RESTRICT')]
        private AttributeGroup $group,
        #[ORM\Column(type: Types::BOOLEAN)]
        private bool $translatable,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->labels = new ArrayCollection();
        $this->options = new ArrayCollection();
        $this->filtering = AttributeFiltering::off();
    }

    public static function define(Code $code, string $type, AttributeGroup $group, Labels $labels, AttributeSettings $settings, bool $translatable): self
    {
        $attribute = new self($code->value, $type, $group, $translatable);
        $attribute->relabel($labels, Labels::of([]));
        $attribute->reconfigure($settings);

        return $attribute;
    }

    public function relabel(Labels $labels, Labels $help): void
    {
        if ($labels->all() === []) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.label_required');
        }
        LabelRows::sync($this->labels, $labels, fn (string $locale, string $label): AttributeLabel => new AttributeLabel($this, $locale, $label));
        foreach ($this->labels as $row) {
            $row->explain($help->in($row->getLocale()));
        }
    }

    public function placeIn(AttributeGroup $group, int $position): void
    {
        $this->group = $group;
        $this->position = max(0, $position);
    }

    public function reconfigure(AttributeSettings $settings): void
    {
        $this->settings = $settings->toArray();
    }

    public function changeType(string $type, AttributeSettings $settings): void
    {
        if ($type !== $this->type) {
            $this->guardNotName();
            $this->options->clear();
        }
        $this->type = $type;
        $this->reconfigure($settings);
    }

    public function makeTranslatable(bool $translatable): void
    {
        if ($translatable !== $this->translatable) {
            $this->guardNotName();
        }
        $this->translatable = $translatable;
    }

    public function requireUniqueValues(bool $unique): void
    {
        $this->uniqueValues = $unique;
    }

    public function filter(AttributeFiltering $filtering): void
    {
        $this->filtering = $filtering;
    }

    public function identifyExternally(?string $externalId): void
    {
        $this->externalId = ExternalId::normalise($externalId);
    }

    /**
     * A choice with this code is relabelled; a new code is added at the end.
     */
    public function offerChoice(Code $code, Labels $labels): AttributeOption
    {
        foreach ($this->options as $option) {
            if ($option->getCode() === $code->value) {
                $option->relabel($labels);

                return $option;
            }
        }
        $option = new AttributeOption($this, $code->value, $this->options->count(), $labels);
        $this->options->add($option);

        return $option;
    }

    public function withdrawChoice(AttributeOption $option): void
    {
        $this->options->removeElement($option);
    }

    /**
     * @param list<string> $codes the choices in their new order; choices left out keep their place after them
     */
    public function orderChoices(array $codes): void
    {
        $order = array_flip($codes);
        $choices = $this->options->toArray();
        usort($choices, static fn (AttributeOption $a, AttributeOption $b): int => [$order[$a->getCode()] ?? \PHP_INT_MAX, $a->getPosition()] <=> [$order[$b->getCode()] ?? \PHP_INT_MAX, $b->getPosition()]);
        foreach ($choices as $position => $choice) {
            $choice->moveTo($position);
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): Code
    {
        return Code::of($this->code);
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getGroup(): AttributeGroup
    {
        return $this->group;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function isTranslatable(): bool
    {
        return $this->translatable;
    }

    public function hasUniqueValues(): bool
    {
        return $this->uniqueValues;
    }

    public function getFiltering(): AttributeFiltering
    {
        return $this->filtering;
    }

    public function getSettings(): AttributeSettings
    {
        return AttributeSettings::of($this->settings);
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function getLabels(): Labels
    {
        return LabelRows::labels($this->labels);
    }

    public function getHelp(): Labels
    {
        $help = [];
        foreach ($this->labels as $row) {
            $help[$row->getLocale()] = $row->getHelp();
        }

        return Labels::of($help, 2000);
    }

    /**
     * @return list<AttributeOption> in order
     */
    public function getChoices(): array
    {
        $choices = $this->options->toArray();
        usort($choices, static fn (AttributeOption $a, AttributeOption $b): int => $a->getPosition() <=> $b->getPosition());

        return $choices;
    }

    public function isName(): bool
    {
        return $this->code === self::NAME;
    }

    private function guardNotName(): void
    {
        if ($this->isName()) {
            throw CatalogRuleViolation::because('yiggle_hive.catalog.error.name_is_fixed');
        }
    }
}
