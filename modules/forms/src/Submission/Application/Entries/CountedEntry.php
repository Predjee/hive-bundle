<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Entries;

/**
 * One row of a repeatable group, or one unit of a number somebody chose.
 *
 * @api
 */
final readonly class CountedEntry
{
    /**
     * @param string|null $name of the person: from the row, else who sent it
     * @param string|null $kind what was chosen in the row, or the question the number answers; without what comes from an option source
     * @param array<string, array<string, string>> $choices what was chosen from option sources: labels by value, by source such as `workshops` or `shop_products:all`
     */
    public function __construct(
        public ?string $name,
        public ?string $kind,
        public array $choices = [],
    ) {
    }
}
