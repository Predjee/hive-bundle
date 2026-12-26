<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Form\Domain\Model\FormInterface;

/**
 * A code of a series takes its terms from the series and is used once; its own flag can only switch it off.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_discount_codes')]
#[ORM\UniqueConstraint(name: 'hive_discount_codes_code', columns: ['code'])]
#[ORM\AssociationOverrides([
    new ORM\AssociationOverride(
        name: 'forms',
        joinColumns: [new ORM\JoinColumn(name: 'code_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')],
        inverseJoinColumns: [new ORM\JoinColumn(name: 'form_uuid', referencedColumnName: 'uuid', nullable: false, onDelete: 'CASCADE')],
        joinTable: new ORM\JoinTable(name: 'hive_discount_code_forms'),
    ),
])]
final class DiscountCode
{
    use CountsInForms;

    #[ORM\Id]
    #[ORM\Column(name: 'uuid', type: 'string', length: 36)]
    private string $uuid;

    #[ORM\Column(name: 'code', type: 'string', length: 64)]
    private string $code = '';

    #[ORM\Column(name: 'type', length: 20, enumType: DiscountType::class)]
    private DiscountType $type = DiscountType::Percentage;

    // Percentage (1–100) or a fixed amount in minor units.
    #[ORM\Column(name: 'value', type: 'integer')]
    private int $value = 0;

    #[ORM\Column(name: 'valid_from', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validFrom = null;

    #[ORM\Column(name: 'valid_until', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $validUntil = null;

    #[ORM\Column(name: 'active', type: 'boolean', options: [
        'default' => true,
    ])]
    private bool $active = true;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: DiscountCodeSeries::class)]
    #[ORM\JoinColumn(name: 'series_uuid', referencedColumnName: 'uuid', nullable: true, onDelete: 'CASCADE')]
    private ?DiscountCodeSeries $series = null;

    #[ORM\Embedded(class: DiscountConditions::class, columnPrefix: false)]
    private DiscountConditions $conditions;

    #[ORM\Embedded(class: DiscountCodeUses::class, columnPrefix: false)]
    private DiscountCodeUses $usage;

    public function __construct(?string $uuid = null)
    {
        $this->uuid = $uuid ?: Uuid::v7()->toRfc4122();
        $this->createdAt = new \DateTimeImmutable();
        $this->forms = new ArrayCollection();
        $this->conditions = new DiscountConditions();
        $this->usage = DiscountCodeUses::unused();
    }

    public static function inSeries(DiscountCodeSeries $series, string $code): self
    {
        $discountCode = new self()->changeCode($code)->limitUses(1);
        $discountCode->series = $series;

        return $discountCode;
    }

    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * @param string|null $holder the visitor asking; their own hold does not count against them
     */
    public function isUsableFor(string $formUuid, \DateTimeImmutable $now, ?string $holder = null): bool
    {
        $validFrom = $this->getValidFrom();
        $validUntil = $this->getValidUntil();

        return $this->isActive()
            && ($validFrom === null || $validFrom <= $now)
            && ($validUntil === null || $validUntil >= $now)
            && $this->usage->hasUsesLeft()
            && (! $this->isLimitedToForms() || \in_array($formUuid, $this->getForms(), true))
            && ! $this->usage->isHeldByOther($holder, $now);
    }

    public function usage(): DiscountCodeUses
    {
        return $this->usage;
    }

    public function toApplied(): AppliedDiscount
    {
        return new AppliedDiscount($this->code, $this->getType(), $this->getValue(), conditions: $this->getConditions());
    }

    public function getSeries(): ?DiscountCodeSeries
    {
        return $this->series;
    }

    public function getUuid(): string
    {
        return $this->uuid;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function changeCode(string $code): self
    {
        $this->assertOwnTerms();
        $this->code = self::normalize($code);

        return $this;
    }

    public function getType(): DiscountType
    {
        return $this->series?->getType() ?? $this->type;
    }

    public function changeType(DiscountType $type): self
    {
        $this->assertOwnTerms();
        $this->type = $type;

        return $this;
    }

    public function getValue(): int
    {
        return $this->series?->getValue() ?? $this->value;
    }

    public function changeValue(int $value): self
    {
        $this->assertOwnTerms();
        $this->value = max(0, $value);

        return $this;
    }

    public function getConditions(): DiscountConditions
    {
        return $this->series?->getConditions() ?? $this->conditions;
    }

    public function changeConditions(DiscountConditions $conditions): self
    {
        $this->assertOwnTerms();
        $this->conditions = $conditions;

        return $this;
    }

    public function getValidFrom(): ?\DateTimeImmutable
    {
        return $this->series !== null ? $this->series->getValidFrom() : $this->validFrom;
    }

    /**
     * Either end may be open.
     */
    public function changeValidity(?\DateTimeImmutable $from, ?\DateTimeImmutable $until): self
    {
        $this->assertOwnTerms();
        if ($from !== null && $until !== null && $until < $from) {
            throw new \InvalidArgumentException('A discount cannot end before it starts.');
        }
        $this->validFrom = $from;
        $this->validUntil = $until;

        return $this;
    }

    public function getValidUntil(): ?\DateTimeImmutable
    {
        return $this->series !== null ? $this->series->getValidUntil() : $this->validUntil;
    }

    public function limitUses(?int $maxUses): self
    {
        $this->assertOwnTerms();
        $this->usage = $this->usage->limitedTo($maxUses);

        return $this;
    }

    /**
     * Whether it counts in some forms only, also when none of them is left.
     */
    public function isLimitedToForms(): bool
    {
        return $this->series?->isLimitedToForms() ?? $this->limitedToForms;
    }

    /**
     * @return list<string> their uuids
     */
    public function getForms(): array
    {
        return $this->series?->getForms() ?? $this->ownForms();
    }

    /**
     * @param list<FormInterface> $forms none for every form
     */
    public function restrictToForms(array $forms): self
    {
        $this->assertOwnTerms();

        return $this->chooseForms($forms);
    }

    public function isActive(): bool
    {
        return $this->active && ($this->series?->isActive() ?? true);
    }

    /**
     * Without its series.
     */
    public function isSwitchedOn(): bool
    {
        return $this->active;
    }

    public function activate(): self
    {
        $this->active = true;

        return $this;
    }

    public function deactivate(): self
    {
        $this->active = false;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    private function assertOwnTerms(): void
    {
        if ($this->series !== null) {
            throw new \DomainException('A code of a series takes its terms from the series.');
        }
    }
}
