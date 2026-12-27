<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Admin\Input;

/**
 * The texts of one language copied into the language being edited, over what is there only when asked.
 *
 * @internal
 */
final readonly class CopyProductLanguageInput
{
    public function __construct(
        public string $from = '',
        public bool $overwrite = false,
    ) {
    }
}
