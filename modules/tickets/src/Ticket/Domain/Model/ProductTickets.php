<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain\Model;

use Doctrine\ORM\Mapping as ORM;

/**
 * Every unit of this item of the shop is a ticket of a kind.
 *
 * @internal
 */
#[ORM\Entity]
#[ORM\Table(name: 'hive_ticket_products')]
class ProductTickets
{
    /**
     * @param string $itemId a product without variants, or one variant
     */
    public function __construct(
        #[ORM\Id]
        #[ORM\Column(name: 'item_id', length: 64)]
        private string $itemId,
        #[ORM\ManyToOne(targetEntity: Kind::class)]
        #[ORM\JoinColumn(name: 'kind_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
        private Kind $kind,
    ) {
    }

    public function getItemId(): string
    {
        return $this->itemId;
    }

    public function getKind(): Kind
    {
        return $this->kind;
    }

    public function give(Kind $kind): void
    {
        $this->kind = $kind;
    }
}
