<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What a visitor wants to order. It reserves nothing, and its token is stored as a hash, so the table opens no cart.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_carts')]
#[ORM\UniqueConstraint(name: 'hive_shop_carts_token', columns: ['token_hash'])]
#[ORM\Index(name: 'hive_shop_carts_used', columns: ['used_at'])]
final class Cart
{
    public const int MAX_LINES = 50;

    public const int MAX_UNITS = 999;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * @var Collection<int, CartLine>
     */
    #[ORM\OneToMany(targetEntity: CartLine::class, mappedBy: 'cart', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy([
        'id' => 'ASC',
    ])]
    private Collection $lines;

    public function __construct(
        #[ORM\Column(name: 'token_hash', length: 64)]
        private string $tokenHash,
        #[ORM\Column(name: 'used_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $usedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->lines = new ArrayCollection();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
    }

    public function getUsedAt(): \DateTimeImmutable
    {
        return $this->usedAt;
    }

    public function used(\DateTimeImmutable $now): void
    {
        $this->usedAt = $now;
    }

    /**
     * @return list<CartLine> in the order they were added
     */
    public function getLines(): array
    {
        return array_values($this->lines->toArray());
    }

    public function line(string $itemId): ?CartLine
    {
        return array_find($this->getLines(), static fn (CartLine $line): bool => $line->getItemId() === $itemId);
    }

    public function isFull(): bool
    {
        return $this->lines->count() >= self::MAX_LINES;
    }

    /**
     * Sets how many units of the item the visitor wants, at the price the visitor saw.
     */
    public function want(string $productId, string $itemId, string $name, int $units, Money $seen): void
    {
        $line = $this->line($itemId);
        if ($line === null) {
            $line = new CartLine($this, $productId, $itemId);
            $this->lines->add($line);
        }
        $line->want($units, $name, $seen);
    }

    public function remove(string $itemId): void
    {
        $line = $this->line($itemId);
        if ($line !== null) {
            $this->lines->removeElement($line);
        }
    }
}
