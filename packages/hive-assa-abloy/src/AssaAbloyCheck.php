<?php

declare(strict_types=1);

namespace Yiggle\HiveAssaAbloy;

use Yiggle\Hive\Shared\Application\Access\GateStaysClosed;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;

/**
 * Whether the gates can be reached. It opens none.
 *
 * @internal
 */
final readonly class AssaAbloyCheck implements SetupCheckInterface
{
    /**
     * @param array<string, array{name: string, host: string, port: int, unit: int, coil: int, pulse: int}> $gates
     */
    public function __construct(
        private Modbus $modbus,
        private array $gates,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        return array_map($this->of(...), array_values($this->gates));
    }

    /**
     * @param array{name: string, host: string, port: int, unit: int, coil: int, pulse: int} $gate
     */
    private function of(array $gate): CheckResult
    {
        try {
            fclose($this->modbus->connect($gate['host'], $gate['port']));
        } catch (GateStaysClosed $problem) {
            return CheckResult::error(AssaAbloy::NAME, $gate['name'] . ': ' . $problem->getMessage());
        }

        return CheckResult::ok(AssaAbloy::NAME, $gate['name'] . ' can be reached. Whether the coil is the right one shows when you let somebody in.');
    }
}
