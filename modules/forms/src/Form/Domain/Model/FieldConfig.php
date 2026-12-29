<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Model;

use Yiggle\Hive\Shared\Domain\WholeNumber;

/**
 * Every getter tolerates missing keys and wrong types, as the JSON is edited by people.
 *
 * @phpstan-type Option array{label: string, value: string, price: mixed, capacity: mixed, conditions: mixed, priceMinor: int|null, taxCategory: string|null, supplyKind: string|null, itemReference: string|null, soldOut: bool, offered: bool, hint: string|null, image: string|null, surcharge: bool, description: string|null, day: string|null, shortLabel: string|null, left: int|null, fromMinor: int|null, onTop: bool}
 * @api
 */
final readonly class FieldConfig
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        private array $values,
    ) {
    }

    /**
     * @param array<string, mixed> $values
     */
    public static function of(array $values): self
    {
        return new self($values);
    }

    public function has(string $key): bool
    {
        return isset($this->values[$key]) && $this->values[$key] !== '';
    }

    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->values[$key] ?? null;

        return \is_scalar($value) && (string) $value !== '' ? (string) $value : $default;
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->string($key);

        return trim($value) === '' ? null : $value;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->values[$key] ?? null;

        return WholeNumber::of($value) ?? $default;
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->values[$key] ?? null;

        return WholeNumber::of($value);
    }

    public function float(string $key, float $default = 0.0): float
    {
        $value = $this->values[$key] ?? null;

        return is_numeric($value) ? (float) $value : $default;
    }

    public function nullableFloat(string $key): ?float
    {
        $value = $this->values[$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->values[$key] ?? null;

        return match (true) {
            \is_bool($value) => $value,
            $value === 1, $value === '1', $value === 'true' => true,
            $value === 0, $value === '0', $value === 'false' => false,
            default => $default,
        };
    }

    /**
     * Without entries lacking a label or value. Options from an option source also carry their price in minor units,
     * tax category, supply kind, item reference and how they are
     * offered.
     *
     * @return list<Option>
     */
    public function options(): array
    {
        $options = [];
        foreach (\is_array($this->values['options'] ?? null) ? $this->values['options'] : [] as $option) {
            if (\is_array($option) && \is_scalar($option['label'] ?? null) && \is_scalar($option['value'] ?? null)) {
                $options[] = self::option($option);
            }
        }

        return $options;
    }

    /**
     * @param array<mixed> $option with a scalar label and value
     *
     * @return Option
     */
    private static function option(array $option): array
    {
        $priceMinor = $option['priceMinor'] ?? null;

        return [
            'label' => (string) $option['label'],
            'value' => (string) $option['value'],
            'price' => $option['price'] ?? null,
            'capacity' => $option['capacity'] ?? null,
            'conditions' => $option['conditions'] ?? null,
            'priceMinor' => \is_int($priceMinor) && $priceMinor >= 0 ? $priceMinor : null,
            'taxCategory' => self::text($option, 'taxCategory'),
            'supplyKind' => self::text($option, 'supplyKind'),
            'itemReference' => self::text($option, 'itemReference'),
            'soldOut' => ($option['soldOut'] ?? false) === true,
            'offered' => ($option['offered'] ?? true) !== false,
            'hint' => self::text($option, 'hint'),
            'image' => self::text($option, 'image'),
            'surcharge' => ($option['surcharge'] ?? false) === true,
            'description' => self::text($option, 'description'),
            'day' => self::text($option, 'day'),
            'shortLabel' => self::text($option, 'shortLabel'),
            'left' => \is_int($option['left'] ?? null) ? $option['left'] : null,
            'fromMinor' => \is_int($option['fromMinor'] ?? null) ? $option['fromMinor'] : null,
            'onTop' => ($option['onTop'] ?? false) === true,
        ];
    }

    /**
     * @param array<mixed> $values
     */
    private static function text(array $values, string $key): ?string
    {
        return \is_string($values[$key] ?? null) ? $values[$key] : null;
    }

    /**
     * The settings of a repeatable group's row fields; none for another field.
     *
     * @return list<array<string, mixed>>
     */
    public function rowFields(): array
    {
        $rows = [];
        foreach (\is_array($this->values['rowFields'] ?? null) ? $this->values['rowFields'] : [] as $row) {
            if (\is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @return list<string> the field types of a repeatable group's rows
     */
    public function rowFieldTypes(): array
    {
        $types = [];
        foreach ($this->rowFields() as $row) {
            if (\is_string($row['type'] ?? null) && $row['type'] !== '') {
                $types[] = $row['type'];
            }
        }

        return $types;
    }

    /**
     * The row fields that have a name, by name.
     *
     * @return array<string, array<string, mixed>>
     */
    public function namedRowFields(): array
    {
        $rows = [];
        foreach ($this->rowFields() as $row) {
            if (\is_string($row['name'] ?? null) && $row['name'] !== '') {
                $rows[$row['name']] = $row;
            }
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $values = $this->values[$key] ?? null;

        return \is_array($values) ? array_values(array_map(strval(...), array_filter($values, \is_scalar(...)))) : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->values;
    }
}
