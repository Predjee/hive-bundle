<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

use Yiggle\Hive\Ticket\Application\Admin\CrowdInput;
use Yiggle\Hive\Ticket\Application\Admin\RuleInput;

/**
 * When people can come: the usual week and what is different from it.
 *
 * @internal
 */
final readonly class SavePlan
{
    /**
     * @param string|null     $partId of a part with times of its own, null for the event
     * @param list<RuleInput> $rules
     */
    public function __construct(
        public string $occasionId,
        public ?string $partId,
        public array $rules,
        public ?CrowdInput $crowd = null,
    ) {
    }
}
