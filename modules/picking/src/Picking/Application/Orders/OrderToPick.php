<?php

declare(strict_types=1);

namespace Yiggle\Hive\Picking\Application\Orders;

/**
 * An order with goods that still have to go out.
 *
 * @api
 */
final readonly class OrderToPick
{
    /**
     * @param string            $id        at most 80 characters
     * @param string            $reference what people know it by
     * @param list<GoodsToPick> $goods     what is left; never empty
     * @param string            $locale    the language of the packing slip
     */
    public function __construct(
        public string $id,
        public string $reference,
        public \DateTimeImmutable $placedAt,
        public array $goods,
        public Destination $to = new Destination(),
        public string $locale = 'en',
    ) {
    }

    public function units(): int
    {
        return array_sum(array_column($this->goods, 'units'));
    }

    /**
     * @internal
     */
    public function known(string $id): self
    {
        return new self($id, $this->reference, $this->placedAt, $this->goods, $this->to, $this->locale);
    }
}
