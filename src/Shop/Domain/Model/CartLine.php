<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * Units of one item in a cart. The name and price are what the visitor saw: the name says what is gone when the
 * catalogue no longer has it, the price tells a changed one apart. Neither is ever charged.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_cart_lines')]
#[ORM\UniqueConstraint(name: 'hive_shop_cart_lines_item', columns: ['cart_id', 'item_id'])]
final class CartLine
{
    private const int NAME_LENGTH = 255;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'name', length: self::NAME_LENGTH)]
    private string $name = '';

    #[ORM\Column(name: 'units', type: Types::INTEGER)]
    private int $units = 0;

    #[ORM\Column(name: 'seen_cents', type: Types::INTEGER)]
    private int $seenMinor = 0;

    #[ORM\Column(name: 'seen_currency', length: 3)]
    private string $seenCurrency = '';

    public function __construct(
        #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'lines')]
        #[ORM\JoinColumn(name: 'cart_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Cart $cart,
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCart(): Cart
    {
        return $this->cart;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getUnits(): int
    {
        return $this->units;
    }

    public function getSeen(): Money
    {
        return new Money($this->seenMinor, $this->seenCurrency);
    }

    public function want(int $units, string $name, Money $seen): void
    {
        if ($units < 1 || $units > Cart::MAX_UNITS) {
            throw new \InvalidArgumentException(\sprintf('A cart line has 1 to %d units.', Cart::MAX_UNITS));
        }
        $this->units = $units;
        $this->name = mb_substr($name, 0, self::NAME_LENGTH);
        $this->seenMinor = $seen->minor;
        $this->seenCurrency = $seen->currency;
    }
}
