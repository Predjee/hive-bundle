<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Gate;

use Yiggle\Hive\Shared\Application\Access\GateOpeners;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Model\Gate;

/**
 * Opens the gate at a door for who was let in there just now.
 *
 * @internal
 */
final readonly class OpensGate
{
    /**
     * A phone without a connection tells later who came. Nobody stands at the gate for them any more.
     */
    private const string JUST_NOW = '-15 seconds';

    public function __construct(
        private GateOpeners $openers,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param \DateTimeImmutable|null $at when they came, null for now
     *
     * @return bool|null whether it opened; null when there is nothing to open
     */
    public function after(Gate $door, Admission $admission, ?\DateTimeImmutable $at): ?bool
    {
        $gate = $door->getOpens();
        if ($gate === null || ! \in_array($admission, [Admission::Welcome, Admission::Goodbye], true) || ($at !== null && $at < $this->clock->now()->modify(self::JUST_NOW))) {
            return null;
        }

        return $this->openers->open($gate);
    }
}
