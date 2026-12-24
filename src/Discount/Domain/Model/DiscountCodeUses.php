<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * How often a code may be used and has been, and who holds or used it. The repository counts uses and holds with
 * guarded updates, so two visitors never take the last use.
 *
 * @internal
 */
#[ORM\Embeddable]
final class DiscountCodeUses
{
    private function __construct(
        #[ORM\Column(name: 'max_uses', type: 'integer', nullable: true)]
        private ?int $maxUses,
        #[ORM\Column(name: 'uses', type: 'integer', options: [
            'default' => 0,
        ])]
        private int $uses,
        #[ORM\Column(name: 'held_by', type: 'string', length: 36, nullable: true)]
        private ?string $heldBy,
        #[ORM\Column(name: 'held_until', type: 'datetime_immutable', nullable: true)]
        private ?\DateTimeImmutable $heldUntil,
        #[ORM\Column(name: 'used_by', type: 'string', length: 36, nullable: true)]
        private ?string $usedBy,
    ) {
    }

    public static function unused(): self
    {
        return new self(null, 0, null, null, null);
    }

    public function maxUses(): ?int
    {
        return $this->maxUses;
    }

    public function uses(): int
    {
        return $this->uses;
    }

    public function heldBy(): ?string
    {
        return $this->heldBy;
    }

    public function heldUntil(): ?\DateTimeImmutable
    {
        return $this->heldUntil;
    }

    public function usedBy(): ?string
    {
        return $this->usedBy;
    }

    public function hasUsesLeft(): bool
    {
        return self::leftOf($this->maxUses, $this->uses);
    }

    /**
     * For a list that reads the columns without loading the code.
     */
    public static function leftOf(?int $maxUses, int $uses): bool
    {
        return $maxUses === null || $uses < $maxUses;
    }

    /**
     * A shared code with a maximum is counted on completion instead.
     */
    public function isSingleUse(): bool
    {
        return $this->maxUses === 1;
    }

    public function isHeldByOther(?string $holder, \DateTimeImmutable $now): bool
    {
        return $this->heldBy !== null && $this->heldBy !== $holder && $this->heldUntil !== null && $this->heldUntil >= $now;
    }

    /**
     * No limit for a maximum below one.
     */
    public function limitedTo(?int $maxUses): self
    {
        $limit = $maxUses !== null && $maxUses > 0 ? $maxUses : null;

        return new self($limit, $this->uses, $this->heldBy, $this->heldUntil, $this->usedBy);
    }
}
