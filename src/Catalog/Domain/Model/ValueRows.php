<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\Collection;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * Reads and writes the rows of one value. A row keeps its place when its part and position stay, and only holds
 * another value, as removing and adding the same key in one flush breaks the unique key.
 *
 * @internal
 */
final class ValueRows
{
    private function __construct()
    {
    }

    /**
     * @param Collection<int, ValueRow>                        $rows
     * @param list<ValuePart>                                  $parts
     * @param \Closure(string $value, int $position): ValueRow  $create
     * @param \Closure(string): AttributeOption                $option
     */
    public static function replace(Collection $rows, ValueKey $key, AttributeValue $value, array $parts, \Closure $create, \Closure $option): void
    {
        $existing = [];
        foreach ($rows as $row) {
            if ($row->key()->id() === $key->id()) {
                $existing[$row->getPart() . '#' . $row->getPosition()] = $row;
            }
        }
        foreach ($parts as $part) {
            foreach ($value->all($part->name) as $position => $stored) {
                $slot = $part->name . '#' . $position;
                self::hold($rows, $existing[$slot] ?? $create($part->name, $position), $part, $stored, $option);
                unset($existing[$slot]);
            }
        }
        foreach ($existing as $left) {
            $rows->removeElement($left);
        }
    }

    /**
     * @param Collection<int, ValueRow>         $rows
     * @param \Closure(string): AttributeOption $option
     */
    private static function hold(Collection $rows, ValueRow $row, ValuePart $part, StoredValue $stored, \Closure $option): void
    {
        if ($stored->kind !== $part->kind) {
            throw new \LogicException(\sprintf('Part "%s" stores %s values, not %s.', $part->name, $part->kind->value, $stored->kind->value));
        }
        $row->hold($stored, $option);
        if (! $rows->contains($row)) {
            $rows->add($row);
        }
    }

    /**
     * @param Collection<int, ValueRow> $rows
     * @param list<ValuePart>           $parts
     */
    public static function read(Collection $rows, ValueKey $key, array $parts): AttributeValue
    {
        $kinds = [];
        foreach ($parts as $part) {
            $kinds[$part->name] = $part->kind;
        }
        $values = [];
        foreach ($rows as $row) {
            $kind = $kinds[$row->getPart()] ?? null;
            $stored = $kind === null || $row->key()->id() !== $key->id() ? null : $row->stored($kind);
            if ($stored instanceof StoredValue) {
                $values[$row->getPart()][$row->getPosition()] = $stored;
            }
        }
        foreach ($values as $part => $byPosition) {
            ksort($byPosition);
            $values[$part] = array_values($byPosition);
        }

        return AttributeValue::fromRows($values);
    }

    /**
     * Whether two owners hold the same value of the property in one locale.
     *
     * @param Collection<int, ValueRow> $rows
     */
    public static function repeats(Collection $rows, Attribute $attribute): bool
    {
        $seen = [];
        foreach ($rows as $row) {
            if ($row->getAttribute() !== $attribute) {
                continue;
            }
            $value = $row->key()->locale . '|' . $row->signature();
            $owner = $row->key()->ownerId;
            if (($seen[$value] ?? $owner) !== $owner) {
                return true;
            }
            $seen[$value] = $owner;
        }

        return false;
    }
}
