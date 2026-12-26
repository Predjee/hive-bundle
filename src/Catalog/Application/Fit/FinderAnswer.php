<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * @internal
 */
final readonly class FinderAnswer
{
    public function __construct(
        public FinderQuestion $question,
        public string $value,
    ) {
    }
}
