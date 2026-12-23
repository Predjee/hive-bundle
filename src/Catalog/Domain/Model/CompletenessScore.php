<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

/**
 * How many required values a product or variant has in a locale, of how many it needs.
 *
 * @api
 */
final readonly class CompletenessScore
{
    public function __construct(
        public int $filled,
        public int $required,
        public bool $complete,
    ) {
        if ($filled < 0 || $required < 0 || $filled > $required) {
            throw new \InvalidArgumentException(\sprintf('A completeness of %d of %d cannot be.', $filled, $required));
        }
    }

    /**
     * @param bool $more whether something else must hold too, such as a complete variant
     */
    public static function of(int $filled, int $required, bool $more = true): self
    {
        return new self($filled, $required, $filled === $required && $more);
    }
}
