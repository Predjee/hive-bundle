<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Merging;

/**
 * The message is an `admin` translation key.
 *
 * @internal
 */
final class MergeNotPossible extends \DomainException
{
    public static function sameContact(): self
    {
        return new self('yiggle_hive.crm.merge.error.same');
    }

    public static function unknown(): self
    {
        return new self('yiggle_hive.crm.merge.error.unknown');
    }
}
