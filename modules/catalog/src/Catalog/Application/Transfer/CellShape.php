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
     * @param string|null           $links   what a link in it can lead to: `products`, `variants` or `both`
     * @param bool                  $choosable whether it holds choices, also when there are none yet
     */
    public function __construct(
        public array $choices = [],
        public bool $multiple = false,
        public bool $boolean = false,
        public ?string $links = null,
        public bool $choosable = false,
    ) {
    }

    /**
     * @return array{choices: array<string, string>, multiple: bool, boolean: bool, links: string|null, choosable: bool}
     */
    public function toArray(): array
    {
        return [
            'choices' => $this->choices,
            'multiple' => $this->multiple,
            'boolean' => $this->boolean,
            'links' => $this->links,
            'choosable' => $this->choosable,
        ];
    }

    /**
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $choices = \is_array($data['choices'] ?? null) ? array_map(strval(...), array_filter($data['choices'], is_scalar(...))) : [];

        return new self($choices, (bool) ($data['multiple'] ?? false), (bool) ($data['boolean'] ?? false), \is_string($data['links'] ?? null) ? $data['links'] : null, (bool) ($data['choosable'] ?? false));
    }
}
