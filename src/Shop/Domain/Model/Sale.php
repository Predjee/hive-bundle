<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A product and its variants for less, from one moment to another. A sale that has begun is never rewritten, only ended,
 * so what something cost earlier stays known. The product is the catalogue's id, as with a Price.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_sales')]
#[ORM\Index(name: 'hive_shop_sales_product', columns: ['product_id', 'starts_at'])]
final class Sale
{
    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'starts_at', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startsAt;

    #[ORM\Column(name: 'ends_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endsAt;

    /**
     * When lists, search and cached pages last heard of its prices.
     */
    #[ORM\Column(name: 'shown_at', type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $shownAt = null;

    public function __construct(
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'currency', length: 3)]
        private string $currency,
        #[ORM\Embedded(class: SaleValue::class, columnPrefix: false)]
        private SaleValue $value,
        \DateTimeImmutable $startsAt,
        ?\DateTimeImmutable $endsAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->startsAt = self::second($startsAt);
        $this->until($endsAt);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getValue(): SaleValue
    {
        return $this->value;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    /**
     * Null while it lasts until somebody ends it.
     */
    public function getEndsAt(): ?\DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function until(?\DateTimeImmutable $end): void
    {
        $end = $end === null ? null : self::second($end);
        if ($end !== null && $end < $this->startsAt) {
            throw new \InvalidArgumentException('A sale ends after it starts.');
        }
        $this->endsAt = $end;
    }

    public function hasStarted(\DateTimeImmutable $at): bool
    {
        return $this->startsAt <= $at;
    }

    public function hasEnded(\DateTimeImmutable $at): bool
    {
        return $this->endsAt !== null && $this->endsAt <= $at;
    }

    public function shown(\DateTimeImmutable $at): void
    {
        $this->shownAt = $at;
    }

    public function getShownAt(): ?\DateTimeImmutable
    {
        return $this->shownAt;
    }

    private static function second(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return $moment->setTime((int) $moment->format('G'), (int) $moment->format('i'), (int) $moment->format('s'));
    }
}
