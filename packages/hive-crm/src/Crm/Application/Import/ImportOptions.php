<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Import;

/**
 * @internal
 */
final readonly class ImportOptions
{
    /**
     * @param array<int, ContactColumn> $columns by the position in a row
     * @param list<string>              $labels  given to everybody
     * @param string                    $consent what everybody in the list said yes to and where; empty when they did not
     */
    public function __construct(
        public array $columns,
        public array $labels,
        public string $consent,
        public string $locale,
    ) {
    }
}
