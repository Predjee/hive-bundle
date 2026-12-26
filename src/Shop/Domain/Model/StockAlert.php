<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/**
 * Somebody wants a mail when an item can be ordered again. It is sent once, and then this is gone.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_shop_stock_alerts')]
#[ORM\UniqueConstraint(name: 'hive_shop_stock_alerts_once', columns: ['item_id', 'email'])]
final class StockAlert
{
    public const int EMAIL_LENGTH = 190;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    public function __construct(
        #[ORM\Column(name: 'product_id', length: 36)]
        private string $productId,
        #[ORM\Column(name: 'item_id', length: 36)]
        private string $itemId,
        #[ORM\Column(name: 'email', length: self::EMAIL_LENGTH)]
        private string $email,
        #[ORM\Column(name: 'locale', length: 16)]
        private string $locale,
        #[ORM\Column(name: 'site', length: 255)]
        private string $site,
        #[ORM\Column(name: 'asked_at', type: Types::DATETIME_IMMUTABLE)]
        private \DateTimeImmutable $askedAt,
    ) {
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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * Scheme and host of the site it was asked on.
     */
    public function getSite(): string
    {
        return $this->site;
    }

    public function getAskedAt(): \DateTimeImmutable
    {
        return $this->askedAt;
    }
}
