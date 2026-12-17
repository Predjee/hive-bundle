<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Mail;

/**
 * How the organisation hears about new submissions of a form.
 *
 * @internal
 */
enum AdminMailMode: string
{
    case PerSubmission = 'per_submission';
    case DailyDigest = 'daily_digest';
    case None = 'none';

    public function mailsEachSubmission(): bool
    {
        return $this === self::PerSubmission;
    }

    public function mailsTheOrganisation(): bool
    {
        return $this !== self::None;
    }
}
