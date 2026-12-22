<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Admin\Help;

/**
 * A screen a fact leads to, with the button text that names it. Left out for a user without the view permission of its security context.
 *
 * @internal
 */
final readonly class HelpLink
{
    /**
     * @param array<string, string> $attributes route attributes, such as the id of a form
     */
    public function __construct(
        public string $view,
        public string $securityContext,
        public string $label,
        public array $attributes = [],
    ) {
    }
}
