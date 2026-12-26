<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class SubmissionNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function withUuid(string $uuid): self
    {
        return new self(\sprintf('Submission "%s" not found.', $uuid));
    }
}
