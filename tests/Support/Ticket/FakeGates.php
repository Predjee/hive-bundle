<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Ticket;

use Yiggle\Hive\Shared\Application\Access\GateOpenerInterface;
use Yiggle\Hive\Shared\Application\Access\GateStaysClosed;

final class FakeGates implements GateOpenerInterface
{
    /**
     * @var list<string>
     */
    public array $opened = [];

    #[\Override]
    public function key(): string
    {
        return 'fake';
    }

    #[\Override]
    public function gates(): array
    {
        return [
            'left' => 'Left',
            'broken' => 'Broken',
        ];
    }

    #[\Override]
    public function open(string $gate): void
    {
        $gate === 'broken' ? throw new GateStaysClosed('It is broken.') : $this->opened[] = $gate;
    }
}
