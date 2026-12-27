<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Whether a customer is told where to send something.
 *
 * @internal
 */
final readonly class ReturnsCheck implements SetupCheckInterface
{
    private const string NAME = 'Returns';

    public function __construct(
        private ReturnDestination $destination,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        return [$this->destination->lines('en') === []
            ? CheckResult::warning(self::NAME, 'Nobody said where returned goods go. Fill in the address under Hive settings > Business settings, or another one under Shop > Return settings.')
            : CheckResult::ok(self::NAME, 'Customers are told where to send what they return.')];
    }
}
