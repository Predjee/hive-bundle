<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Whether visitors filter on a property and, for a number, the numbered search field it is indexed in, so a new
 * filterable number needs no new field. A property that does not filter holds no slot.
 *
 * @internal
 */
#[ORM\Embeddable]
final class AttributeFiltering
{
    private function __construct(
        #[ORM\Column(type: Types::BOOLEAN)]
        private bool $filterable,
        #[ORM\Column(name: 'search_slot', type: Types::SMALLINT, nullable: true)]
        private ?int $searchSlot,
    ) {
    }

    public static function off(): self
    {
        return new self(false, null);
    }

    public function withFilterable(bool $filterable): self
    {
        return new self($filterable, $filterable ? $this->searchSlot : null);
    }

    public function withSearchSlot(?int $slot): self
    {
        return new self($this->filterable, $this->filterable ? $slot : null);
    }

    public function isOn(): bool
    {
        return $this->filterable;
    }

    public function searchSlot(): ?int
    {
        return $this->searchSlot;
    }
}
