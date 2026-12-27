<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Infrastructure\Sulu\Admin;

/**
 * Translation keys of a record list; without a placeholder it has no search.
 *
 * @internal
 */
final readonly class RecordListTexts
{
    public function __construct(
        public string $label,
        public string $empty,
        public ?string $emptyNext = null,
        public ?string $searchPlaceholder = null,
    ) {
    }
}
