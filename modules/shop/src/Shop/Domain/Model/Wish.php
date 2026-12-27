<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * A product, or one variant of it, on somebody's wish list. The owner is a browser until its visitor logs in.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_wishes')]
#[ORM\UniqueConstraint(name: 'hive_shop_wishes_once', columns: ['owner', 'product_id', 'item_id'])]
#[ORM\Index(name: 'hive_shop_wishes_added', columns: ['added_at'])]
final class Wish
{
    private const string BROWSER = 'browser:';

    private const string BUYER = 'buyer:';

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    /**
     * @param string $itemId empty for the product as such, while its variant is not chosen
     */
    public function __construct(
        #[ORM\Column(name: 'owner', length: 80)]
        private string $owner,
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'added_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $addedAt,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
    }

    /**
     * Hashed, so the table opens nobody's list.
     */
    public static function ofBrowser(string $token): string
    {
        return self::BROWSER . hash('sha256', $token);
    }

    public static function ofBuyer(string $id): string
    {
        return self::BUYER . $id;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getProductId(): string
    {
        return $this->productId;
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getAddedAt(): \DateTimeImmutable
    {
        return $this->addedAt;
    }

    public function belongsTo(string $owner): void
    {
        $this->owner = $owner;
    }

    public function isSameAs(self $other): bool
    {
        return $this->productId === $other->productId && $this->itemId === $other->itemId;
    }
}
