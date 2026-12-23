<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;

/**
 * Reads the settings an administrator entered, refusing what a type cannot use.
 *
 * @internal
 */
final readonly class SettingsInput
{
    /**
     * @param array<string, mixed> $input
     */
    private function __construct(
        private array $input,
    ) {
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function of(array $input): self
    {
        return new self($input);
    }

    /**
     * @throws InvalidAttributeInput
     */
    public function int(string $key, int $min, int $max, ?int $default = null): ?int
    {
        $value = $this->input[$key] ?? null;
        if ($value === null || $value === '') {
            return $default;
        }
        if (! is_numeric($value) || (int) $value !== $value || (int) $value < $min || (int) $value > $max) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.setting_out_of_range', [
                '{setting}' => $key,
                '{min}' => $min,
                '{max}' => $max,
            ]);
        }

        return (int) $value;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->input[$key] ?? false, \FILTER_VALIDATE_BOOL);
    }

    public function string(string $key, int $maxLength = 40): ?string
    {
        $value = $this->input[$key] ?? null;
        $value = \is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }

    /**
     * @param list<string> $allowed
     *
     * @throws InvalidAttributeInput
     */
    public function oneOf(string $key, array $allowed, string $default): string
    {
        $value = $this->input[$key] ?? null;
        if ($value === null || $value === '') {
            return $default;
        }
        if (! \in_array($value, $allowed, true)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.setting_not_allowed', [
                '{setting}' => $key,
            ]);
        }

        return $value;
    }

    /**
     * @param list<string> $allowed
     *
     * @return list<string>
     */
    public function someOf(string $key, array $allowed): array
    {
        $value = $this->input[$key] ?? [];

        return \is_array($value) ? array_values(array_intersect($allowed, $value)) : [];
    }
}
