<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Transfer;

/**
 * How a column's cells read: choices by their code, several values in one cell, or yes and no.
 *
 * @internal
 */
final readonly class CellShape
{
    /**
     * @param array<string, string> $choices choice id => code
     */
    public function __construct(
        public array $choices = [],
        public bool $multiple = false,
        public bool $boolean = false,
    ) {
    }

    /**
     * @return array{choices: array<string, string>, multiple: bool, boolean: bool}
     */
    public function toArray(): array
    {
        return [
            'choices' => $this->choices,
            'multiple' => $this->multiple,
            'boolean' => $this->boolean,
        ];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $choices = \is_array($data['choices'] ?? null) ? array_map(strval(...), array_filter($data['choices'], is_scalar(...))) : [];

        return new self($choices, (bool) ($data['multiple'] ?? false), (bool) ($data['boolean'] ?? false));
    }
}
