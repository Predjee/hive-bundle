<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Composition;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;

/**
 * Which status mail is being written, so a context can attach what belongs to that one mail.
 *
 * @internal
 */
final readonly class StatusMailOccasion
{
    public function __construct(
        public LifecycleMailTypeInterface $type,
        public ?string $occurrence = null,
    ) {
    }
}
