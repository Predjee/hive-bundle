<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

/**
 * A button beside a section. Its route leads to an address under `/admin/`, and that endpoint checks the permission and the access of
 * the form itself. With a `dialog`, the button opens that admin dialog instead of posting at once.
 *
 * @api
 */
final readonly class SectionAction
{
    /**
     * @param array<string, string> $parameters route parameters
     */
    public function __construct(
        public string $key,
        public string $label,
        public string $route,
        public array $parameters = [],
        public SectionActionTone $tone = SectionActionTone::Default,
        public ?string $dialog = null,
    ) {
    }
}
