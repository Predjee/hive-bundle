<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Domain;

/**
 * Where a question has a row for everybody: whose it is.
 *
 * @internal
 */
final readonly class FormRow
{
    /**
     * @param string $question the name of the group
     * @param int    $number   from 1
     */
    public function __construct(
        public string $question,
        public int $number,
    ) {
    }
}
