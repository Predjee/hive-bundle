<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
interface StatusMailerInterface
{
    /**
     * @param string|null $occurrence the one mail of a type that may go out more than once
     */
    public function sendStatusMail(SubmissionInterface $submission, LifecycleMailTypeInterface $type, ?string $occurrence = null): bool;
}
