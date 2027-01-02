<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin;

use Yiggle\Hive\Shared\Application\Access\GateOpeners;
use Yiggle\Hive\Ticket\Domain\Model\GateMachine;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;

/**
 * The gates of the site for the admin: those that ask by themselves, and those a phone can open.
 *
 * @internal
 */
final readonly class MachinesView
{
    public function __construct(
        private GateRepositoryInterface $gates,
        private GateOpeners $openers,
    ) {
    }

    /**
     * @param string $site where a gate asks, such as `https://example.com`
     *
     * @return array<string, mixed>
     */
    public function of(string $site): array
    {
        $openers = $this->openers->all();

        return [
            'accessUrl' => $site . '/_hive/access',
            'machines' => array_map(static fn (GateMachine $machine): array => [
                'id' => $machine->getId(),
                'name' => $machine->getName(),
                'seenAt' => $machine->getSeenAt()?->format(\DATE_ATOM),
            ], $this->gates->machines()),
            'openers' => array_map(static fn (string $id, string $name): array => [
                'id' => $id,
                'name' => $name,
            ], array_keys($openers), $openers),
        ];
    }
}
