<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

/**
 * What a screen was opened for, from its route attributes.
 *
 * @internal
 */
final readonly class HelpSubject
{
    public function __construct(
        public ?string $id = null,
    ) {
    }
}
