<?php

declare(strict_types=1);

namespace Yiggle\HiveAssaAbloy;

use Yiggle\Hive\Shared\Application\Access\GateOpenerInterface;
use Yiggle\Hive\Shared\Application\Access\GateStaysClosed;

/**
 * Releases one passage at a speed gate.
 *
 * @internal
 */
final readonly class AssaAbloy implements GateOpenerInterface
{
    public const string NAME = 'ASSA ABLOY';

    /**
     * @param array<string, array{name: string, host: string, port: int, unit: int, coil: int, pulse: int}> $gates
     */
    public function __construct(
        private Modbus $modbus,
        private array $gates,
    ) {
    }

    #[\Override]
    public function key(): string
    {
        return 'assa_abloy';
    }

    #[\Override]
    public function gates(): array
    {
        return array_map(static fn (array $gate): string => $gate['name'], $this->gates);
    }

    #[\Override]
    public function open(string $gate): void
    {
        $at = $this->gates[$gate] ?? throw new GateStaysClosed(\sprintf('There is no gate "%s" in hive_assa_abloy.gates.', $gate));
        $this->modbus->pulse($at['host'], $at['port'], $at['unit'], $at['coil'], $at['pulse']);
    }
}
