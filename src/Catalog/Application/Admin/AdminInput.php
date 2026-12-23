<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin;

use Yiggle\Hive\Catalog\Domain\Model\Labels;

/**
 * Reads the fields of a catalogue admin form; a label is edited in one locale at a time.
 *
 * @internal
 */
final readonly class AdminInput
{
    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        private array $data,
        private string $locale,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function of(array $data, string $locale): self
    {
        return new self($data, $locale);
    }

    /**
     * The existing labels with this locale's text from the form; an emptied text removes the locale.
     */
    public function labels(string $key, Labels $existing, int $maxLength = Labels::MAX_LENGTH): Labels
    {
        if (! \array_key_exists($key, $this->data)) {
            return $existing;
        }
        $texts = $existing->all();
        $texts[$this->locale] = \is_string($this->data[$key]) ? $this->data[$key] : '';

        return Labels::of($texts, $maxLength);
    }

    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->data);
    }

    public function string(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return \is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function bool(string $key, bool $default = false): bool
    {
        return \array_key_exists($key, $this->data) ? filter_var($this->data[$key], \FILTER_VALIDATE_BOOL) : $default;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function array(string $key): array
    {
        $value = $this->data[$key] ?? null;

        return \is_array($value) ? $value : [];
    }

    public function locale(): string
    {
        return $this->locale;
    }
}
