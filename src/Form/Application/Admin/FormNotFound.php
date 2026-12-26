<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Admin;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class FormNotFound extends \RuntimeException implements MissingRecordInterface
{
    public static function withUuid(string $uuid): self
    {
        return new self(\sprintf('Form "%s" not found.', $uuid));
    }
}
