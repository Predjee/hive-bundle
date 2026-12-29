<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Gate;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\GatePhone;
use Yiggle\Hive\Ticket\Domain\Repository\GateRepositoryInterface;

/**
 * Which phones may scan at a door.
 *
 * @internal
 */
final readonly class GatePhones
{
    /**
     * A phone asks every few seconds, and nobody needs to know it that well.
     */
    private const string SEEN_LATELY = '-1 minute';

    public function __construct(
        private GateRepositoryInterface $gates,
        private GateLinkInterface $link,
        private SiteClock $clock,
    ) {
    }

    /**
     * @param string $key  from the link
     * @param string $name of who holds it
     *
     * @return string|null the token the phone keeps, null when the link opens nothing
     */
    public function connect(string $gateId, string $key, string $name): ?string
    {
        $gate = $this->gates->find($gateId);
        $now = $this->clock->now();
        if ($gate === null || ! $gate->worksAt($now) || ! $this->link->isKeyOf($gate, $key)) {
            return null;
        }
        $token = bin2hex(random_bytes(32));
        $this->gates->add(new GatePhone($gate, mb_substr(trim($name), 0, Gate::MAX_LENGTH), self::hash($token), $now));
        $this->gates->flush();

        return $token;
    }

    /**
     * Null for a phone that was disconnected, or a door that is over.
     */
    public function find(string $gateId, string $token): ?GatePhone
    {
        $phone = $this->gates->phone($gateId, self::hash($token));
        $now = $this->clock->now();
        if ($phone === null || ! $phone->getGate()->worksAt($now)) {
            return null;
        }
        if ($phone->getSeenAt() < $now->modify(self::SEEN_LATELY)) {
            $phone->isSeen($now);
            $this->gates->flush();
        }

        return $phone;
    }

    public function disconnect(GatePhone $phone): void
    {
        $this->gates->remove($phone);
        $this->gates->flush();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
