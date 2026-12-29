<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Door;

/**
 * Tickets as a door keeps them. Read without making objects of them, as a park has a hundred thousand.
 *
 * @phpstan-type DoorEntry array{id: string, part: string, turn: string, day: string, at: \DateTimeImmutable, left: \DateTimeImmutable|null, movedBy: string|null}
 * @phpstan-type DoorTicket array{id: string, code: string, name: string|null, label: string|null, state: string, submission: string|null, reference: string|null, madeAt: \DateTimeImmutable, from: \DateTimeImmutable|null, until: \DateTimeImmutable|null, kinds: list<string>, partSlots: list<array{part: string, from: \DateTimeImmutable, until: \DateTimeImmutable}>, entries: list<DoorEntry>}
 *
 * @internal
 */
interface DoorRowsInterface
{
    /**
     * Those who can come on a day, or that changed. In the order of their ids, so the next page starts after the last one.
     *
     * @return list<string>
     */
    public function page(DoorPage $page, int $most): array;

    /**
     * With the visits that matter on that day: a season of them stays behind.
     *
     * @param list<string> $ids
     *
     * @return list<DoorTicket>
     */
    public function of(array $ids, string $day): array;
}
