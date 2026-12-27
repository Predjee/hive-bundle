<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\FieldValue;

/**
 * A field's option labels by value, indexed once; the first option with a value wins.
 *
 * @internal
 */
final readonly class OptionLabels
{
    /**
     * @param array<string, string> $labels
     */
    private function __construct(
        private array $labels,
    ) {
    }

    /**
     * @param array<mixed> $options
     */
    public static function of(array $options): self
    {
        $labels = [];
        foreach ($options as $option) {
            if (\is_array($option) && \is_scalar($option['value'] ?? null)) {
                $value = (string) $option['value'];
                $labels[$value] ??= \is_scalar($option['label'] ?? null) ? (string) $option['label'] : $value;
            }
        }

        return new self($labels);
    }

    public function isEmpty(): bool
    {
        return $this->labels === [];
    }

    public function labelOf(string $value): ?string
    {
        return $this->labels[$value] ?? null;
    }
}
