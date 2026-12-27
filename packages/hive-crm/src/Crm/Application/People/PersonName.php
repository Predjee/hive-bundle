<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\People;

/**
 * @api
 */
final readonly class PersonName
{
    public function __construct(
        public string $first,
        public string $last,
    ) {
    }
}
