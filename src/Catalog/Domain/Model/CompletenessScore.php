<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * How many required values a product or variant has in a locale, of how many it needs, and which it lacks.
 *
 * @api
 */
final readonly class CompletenessScore
{
    /**
     * @param list<string> $missing the codes of the required properties without a value
     */
    public function __construct(
        public int $filled,
        public int $required,
        public bool $complete,
        public array $missing = [],
    ) {
        if ($filled < 0 || $required < 0 || $filled > $required) {
            throw new \InvalidArgumentException(\sprintf('A completeness of %d of %d cannot be.', $filled, $required));
        }
    }

    /**
     * @param list<string> $missing the codes of the required properties without a value
     * @param bool         $more    whether something else must hold too, such as a complete variant
     */
    public static function of(array $missing, int $required, bool $more = true): self
    {
        $filled = $required - \count($missing);

        return new self($filled, $required, $filled === $required && $more, $missing);
    }
}
