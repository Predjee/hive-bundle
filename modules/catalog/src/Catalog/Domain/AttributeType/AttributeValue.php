<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * A value of one property in one locale: its stored values per part, in order. A type reads and writes only this.
 *
 * @api
 */
final readonly class AttributeValue
{
    /**
     * @param array<string, list<StoredValue>> $parts part name => stored values by position
     */
    private function __construct(
        private array $parts,
    ) {
    }

    public static function empty(): self
    {
        return new self([]);
    }

    public static function of(StoredValue $value): self
    {
        return new self([
            ValuePart::SINGLE => [$value],
        ]);
    }

    /**
     * @param list<StoredValue> $values in order
     */
    public static function list(array $values): self
    {
        return new self($values === [] ? [] : [
            ValuePart::SINGLE => array_values($values),
        ]);
    }

    /**
     * @param array<string, StoredValue|null> $parts part name => stored value; a null part is left out
     */
    public static function parts(array $parts): self
    {
        $kept = [];
        foreach ($parts as $name => $value) {
            if ($value instanceof StoredValue) {
                $kept[$name] = [$value];
            }
        }

        return new self($kept);
    }

    /**
     * @param array<string, list<StoredValue>> $parts
     */
    public static function fromRows(array $parts): self
    {
        return new self(array_filter($parts, static fn (array $values): bool => $values !== []));
    }

    public function isEmpty(): bool
    {
        return $this->parts === [];
    }

    public function first(string $part = ValuePart::SINGLE): ?StoredValue
    {
        return $this->parts[$part][0] ?? null;
    }

    /**
     * @return list<StoredValue>
     */
    public function all(string $part = ValuePart::SINGLE): array
    {
        return $this->parts[$part] ?? [];
    }

    /**
     * @return array<string, list<StoredValue>>
     */
    public function toParts(): array
    {
        return $this->parts;
    }
}
