<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Admin;

use Yiggle\Hive\Notification\Application\Mail\Port\SubmissionSenderInterface;
use Yiggle\Hive\Submission\Application\Admin\PersonNameSubmissionListColumn;
use Yiggle\Hive\Submission\Application\Admin\SubmissionListColumnInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class SubmissionSender implements SubmissionSenderInterface
{
    /**
     * The name and the address do not depend on it.
     */
    private const string ANY_LOCALE = 'en';

    public function __construct(
        private ConfirmationSubmissionListColumn $addresses,
        private PersonNameSubmissionListColumn $names,
    ) {
    }

    #[\Override]
    public function emailOf(SubmissionInterface $submission): ?string
    {
        return self::read($this->addresses, 'email', $submission);
    }

    #[\Override]
    public function nameOf(SubmissionInterface $submission): ?string
    {
        return self::read($this->names, 'name', $submission);
    }

    private static function read(SubmissionListColumnInterface $column, string $key, SubmissionInterface $submission): ?string
    {
        $value = $column->columns([$submission], self::ANY_LOCALE)[$submission->getUuid()][$key] ?? null;

        return \is_string($value) ? $value : null;
    }
}
