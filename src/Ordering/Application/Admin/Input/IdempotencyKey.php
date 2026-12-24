<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

/**
 * One key per dialog, so a retried request never sends money back twice.
 *
 * @internal
 */
final class IdempotencyKey
{
    public const string PATTERN = '/^[A-Za-z0-9-]{1,64}$/';
}
