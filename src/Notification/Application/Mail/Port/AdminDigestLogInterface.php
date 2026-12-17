<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Port;

/**
 * One daily summary per form and day: claimed before collecting, marked sent after. A claim never marked sent can be
 * claimed again after {@see SentMailLogInterface::STALE_CLAIM_MINUTES}.
 *
 * @internal
 */
interface AdminDigestLogInterface
{
    /**
     * False when the summary of that day was sent or another worker holds a recent claim.
     */
    public function claim(string $formUuid, \DateTimeImmutable $at): bool;

    public function markSent(string $formUuid, \DateTimeImmutable $at): void;

    /**
     * After a failure, so a retry can send it.
     */
    public function release(string $formUuid, \DateTimeImmutable $at): void;

    /**
     * When the last summary that went out was claimed; the next one starts there.
     */
    public function lastSentAt(string $formUuid): ?\DateTimeImmutable;
}
