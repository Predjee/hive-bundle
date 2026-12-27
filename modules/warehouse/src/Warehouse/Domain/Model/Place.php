<?php

declare(strict_types=1);

namespace Yiggle\Hive\Warehouse\Domain\Model;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Warehouse\Domain\WarehouseRefused;

/**
 * A place on a shelf, with the code that is on it.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_warehouse_places')]
#[ORM\UniqueConstraint(name: 'hive_warehouse_places_code', columns: ['code'])]
#[ORM\Index(name: 'hive_warehouse_places_sort', columns: ['sort_key'])]
final class Place
{
    public const int MAX_LENGTH = 40;

    /**
     * Numbers in a code are as long as this in the sort key, so A-2 comes before A-10.
     */
    private const int DIGITS = 6;

    #[ORM\Id]
    #[ORM\Column(name: 'id', length: 36)]
    private string $id;

    #[ORM\Column(name: 'code', length: self::MAX_LENGTH)]
    private string $code;

    #[ORM\Column(name: 'sort_key', length: 255)]
    private string $sortKey;

    /**
     * @param bool $isReserve what lies here fills up the places orders are picked from
     */
    public function __construct(
        string $code,
        #[ORM\Column(name: 'is_reserve', type: 'boolean')]
        private bool $isReserve = false,
    ) {
        $this->id = Uuid::v7()->toRfc4122();
        $this->rename($code);
    }

    /**
     * As it is stored: a scanner and a hand write it differently.
     */
    public static function normalized(string $code): string
    {
        return mb_strtoupper(trim((string) preg_replace('/\s+/u', ' ', $code)));
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function isReserve(): bool
    {
        return $this->isReserve;
    }

    /**
     * @throws WarehouseRefused
     */
    public function rename(string $code): void
    {
        $this->code = self::normalized($code);
        if ($this->code === '' || mb_strlen($this->code) > self::MAX_LENGTH) {
            throw WarehouseRefused::noCode();
        }
        $this->sortKey = mb_substr((string) preg_replace_callback('/\d+/', static fn (array $number): string => str_pad($number[0], self::DIGITS, '0', \STR_PAD_LEFT), $this->code), 0, 255);
    }

    public function keepAs(bool $isReserve): void
    {
        $this->isReserve = $isReserve;
    }
}
