<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Domain;

/**
 * Units of one line of the order.
 *
 * @phpstan-type StoredLine array{line: int, units: int, label: string, number: ?string, received: int, sellable: int}
 *
 * @internal
 */
final readonly class ReturnedLine
{
    /**
     * @param int $received what arrived, of the units announced
     * @param int $sellable what of that can be sold again
     */
    public function __construct(
        public int $line,
        public int $units,
        public string $label,
        public ?string $number = null,
        public int $received = 0,
        public int $sellable = 0,
    ) {
    }

    /**
     * @param StoredLine $stored
     */
    public static function stored(array $stored): self
    {
        return new self($stored['line'], $stored['units'], $stored['label'], $stored['number'], $stored['received'], $stored['sellable']);
    }

    /**
     * @return StoredLine
     */
    public function toStore(): array
    {
        return [
            'line' => $this->line,
            'units' => $this->units,
            'label' => $this->label,
            'number' => $this->number,
            'received' => $this->received,
            'sellable' => $this->sellable,
        ];
    }

    public function arrived(int $received, int $sellable): self
    {
        $received = max(0, min($this->units, $received));

        return new self($this->line, $this->units, $this->label, $this->number, $received, max(0, min($received, $sellable)));
    }

    /**
     * "2 × Mug"
     */
    public function text(int $units): string
    {
        return $units === 1 ? $this->label : $units . ' × ' . $this->label;
    }
}
