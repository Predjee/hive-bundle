<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Yiggle\Hive\Shared\Domain\Refusal\MissingRecordInterface;

/**
 * @internal
 */
final class TicketNotFound extends \RuntimeException implements MissingRecordInterface
{
    public function __construct()
    {
        parent::__construct('There is no such ticket.');
    }
}
