<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\AttributeType;

/**
 * A property's settings, made by its type from what an administrator entered, so every read is already valid.
 *
 * @api
 */
final readonly class AttributeSettings
{
    /**
     * @param array<string, scalar|list<scalar>> $settings without empty values
     */
    private function __construct(
        private array $settings,
    ) {
    }

    public static function none(): self
    {
        return new self([]);
    }

    /**
     * @param array<string, scalar|list<scalar>|null> $settings
     */
    public static function of(array $settings): self
    {
        $filled = [];
        foreach ($settings as $key => $value) {
            if ($value !== null && $value !== '') {
                $filled[$key] = $value;
            }
        }

        return new self($filled);
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->settings[$key] ?? null;

        return \is_string($value) ? $value : $default;
    }

    public function int(string $key, ?int $default = null): ?int
    {
        $value = $this->settings[$key] ?? null;

        return \is_int($value) ? $value : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->settings[$key] ?? null;

        return \is_bool($value) ? $value : $default;
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $value = $this->settings[$key] ?? null;

        return \is_array($value) ? array_values(array_filter($value, is_string(...))) : [];
    }

    /**
     * @return array<string, scalar|list<scalar>>
     */
    public function toArray(): array
    {
        return $this->settings;
    }
}
