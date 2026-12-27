<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Bulk;

/**
 * What the editor filled in on the *Change products* form, read by the operation that was chosen.
 *
 * @api
 */
final readonly class BulkInput
{
    /**
     * @param array<string, mixed> $fields the form's fields by name
     * @param array<string, mixed> $values property code => value as the product form sends it
     */
    public function __construct(
        private array $fields,
        private array $values = [],
    ) {
    }

    public function string(string $name): ?string
    {
        $value = $this->fields[$name] ?? null;

        return \is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /**
     * A whole number of at least zero, or null when left empty.
     *
     * @throws BulkRefusal
     */
    public function int(string $name): ?int
    {
        $value = $this->string($name);
        if ($value === null) {
            return null;
        }
        $number = filter_var(trim($value), \FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => 0,
            ],
        ]);

        return \is_int($number) ? $number : throw BulkRefusal::because('yiggle_hive.catalog.error.whole_number');
    }

    public function bool(string $name): bool
    {
        return filter_var($this->fields[$name] ?? false, \FILTER_VALIDATE_BOOL);
    }

    /**
     * @return list<string>
     */
    public function strings(string $name): array
    {
        $value = $this->fields[$name] ?? [];

        return \is_array($value) ? array_values(array_map(strval(...), array_filter($value, is_scalar(...)))) : [];
    }

    /**
     * The value entered for a property through BulkFields::valuesOf(), as the product form would send it.
     */
    public function value(string $propertyCode): mixed
    {
        return $this->values[$propertyCode] ?? null;
    }
}
