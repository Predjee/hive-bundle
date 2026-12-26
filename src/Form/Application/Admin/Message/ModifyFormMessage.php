<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin\Message;

use Yiggle\Hive\Form\Application\Admin\FormAggregateInput;
use Yiggle\Hive\Form\Application\Admin\Version\SaveAs;

/**
 * The handler returns the form.
 *
 * @internal
 */
final readonly class ModifyFormMessage
{
    /**
     * @param array<string, mixed> $payload the raw request, for the admin sections of other contexts
     */
    public function __construct(
        public string $uuid,
        public FormAggregateInput $input,
        public array $payload = [],
        public ?SaveAs $as = null,
    ) {
    }
}
