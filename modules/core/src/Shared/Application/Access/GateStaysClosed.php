<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Application\Access;

/**
 * The gate did not answer, or refused.
 *
 * @api
 */
final class GateStaysClosed extends \RuntimeException
{
}
