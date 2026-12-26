<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Refusal;

/**
 * What was asked for is not there, or not any more. The admin answers it with a 404.
 *
 * @api
 */
interface MissingRecordInterface extends \Throwable
{
}
