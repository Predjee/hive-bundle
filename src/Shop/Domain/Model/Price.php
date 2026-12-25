<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * What a product or variant costs from a moment on. Rows are only added, so what something cost earlier stays known; a
 * row without an amount ends the price. The product and item are the catalogue's ids, not relations: a product that
 * comes back from the trash finds its prices again.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_prices')]
#[ORM\Index(name: 'hive_shop_prices_product', columns: ['product_id', 'currency', 'starts_at'])]
final class Price
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    public function __construct(
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'currency', length: 3)]
        private string $currency,
        #[ORM\Column(name: 'amount_cents', type: Types::INTEGER, nullable: true)]
        private ?int $amountMinor,
        #[ORM\Column(name: 'starts_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $startsAt,
    ) {
        if ($amountMinor !== null && $amountMinor < 0) {
            throw new \InvalidArgumentException('A price is never below zero.');
        }
        $this->id = Uuid::v7()->toRfc4122();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Null when the price ended.
     */
    public function getAmount(): ?Money
    {
        return $this->amountMinor === null ? null : new Money($this->amountMinor, $this->currency);
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }
}
