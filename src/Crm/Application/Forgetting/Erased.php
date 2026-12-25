<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Forgetting;

/**
 * What could not go.
 *
 * @internal
 */
final readonly class Erased
{
    /**
     * @param int $keptSubmissions records without answers, for the books
     * @param bool $contactStays such as of an editor, who logs in with it
     */
    public function __construct(
        public int $keptSubmissions,
        public bool $contactStays,
    ) {
    }
}
