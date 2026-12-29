<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ticket;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tests\Support\Shared\FixedTimeZone;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\Leaving;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Part;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketEntry;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Period;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;
use Yiggle\Hive\Ticket\Domain\TicketState;
use Yiggle\Hive\Ticket\Domain\Visit;

/**
 * The answers of the door, the same that the door in the browser has to give.
 */
final class JudgementTest extends TestCase
{
    private const string NOW = '2027-05-21T20:00:00+02:00';

    /**
     * @param array<string, mixed> $case
     */
    #[DataProvider('cases')]
    public function testTheDoorAnswers(array $case): void
    {
        [$occasion, $parts, $kinds] = self::occasion();
        $slot = isset($case['slot']) ? new TimeSlot($occasion, new \DateTimeImmutable($case['slot'][0]), new \DateTimeImmutable($case['slot'][1]), null) : null;
        $slots = $slot === null ? [] : [$slot];
        foreach ($case['partSlots'] ?? [] as $id => [$starts, $ends]) {
            $slots[] = new TimeSlot($occasion, new \DateTimeImmutable($starts), new \DateTimeImmutable($ends), null, $parts[$id]);
        }
        $ticket = self::ticket($occasion, array_values(array_map(static fn (string $id): Kind => $kinds[$id], $case['kinds'])), $case['madeAt'] ?? self::NOW, $slots);
        $part = $parts[$case['part']];
        self::use($ticket, $part, $case['used'] ?? []);
        self::use($ticket, $part, $case['left'] ?? [], true);
        $ticket->moveTo(TicketState::from($case['state'] ?? 'valid'), new \DateTimeImmutable(self::NOW));

        $at = new \DateTimeImmutable($case['at'] ?? self::NOW);
        $before = \count($ticket->getEntries());
        $admission = $ticket->show($part, new Visit($at, self::day($at), out: $case['out'] ?? false), $at);

        self::assertSame($case['answer'], $admission->value);
        self::assertCount($case['entries'] ?? $before + ($admission === Admission::Welcome ? 1 : 0), $ticket->getEntries());
        if (isset($case['turn'])) {
            self::assertSame($case['turn'], array_last($ticket->getEntries())?->getTurn());
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function cases(): iterable
    {
        foreach (self::fixture()['cases'] as $case) {
            yield $case['name'] => [$case];
        }
    }

    public function testWhatIsSentTwiceCountsOnce(): void
    {
        [$occasion, $parts, $kinds] = self::occasion();
        $ticket = self::ticket($occasion, [$kinds['ten']], self::NOW);
        $at = new \DateTimeImmutable(self::NOW);
        $visit = new Visit($at, self::day($at), id: Uuid::v4()->toRfc4122());

        self::assertSame(Admission::Welcome, $ticket->show($parts['pool'], $visit, $at));
        self::assertSame(Admission::Welcome, $ticket->show($parts['pool'], $visit, $at));
        self::assertCount(1, $ticket->getEntries());
    }

    public function testGoingOutAndComingBackThatIsSentTwiceCountsOnce(): void
    {
        [$occasion, $parts, $kinds] = self::occasion();
        $ticket = self::ticket($occasion, [$kinds['visitor']], self::NOW);
        $at = new \DateTimeImmutable(self::NOW);
        $visit = static fn (bool $out): Visit => new Visit($at, self::day($at), id: Uuid::v4()->toRfc4122(), out: $out);
        $ticket->show($parts['park'], $visit(false), $at);

        foreach ([true, false] as $out) {
            $sent = $visit($out);
            $answer = $out ? Admission::Goodbye : Admission::Welcome;
            self::assertSame([$answer, $answer], [$ticket->show($parts['park'], $sent, $at), $ticket->show($parts['park'], $sent, $at)]);
            self::assertSame($out, $ticket->getEntries()[0]->getLeftAt() !== null);
        }
        self::assertCount(1, $ticket->getEntries());
    }

    public function testOnlyWhoFinishedWalkedThatDay(): void
    {
        [$occasion, $parts, $kinds] = self::occasion();
        $ticket = self::ticket($occasion, [$kinds['visitor']], self::NOW);
        $at = new \DateTimeImmutable(self::NOW);
        $ticket->show($parts['walk'], new Visit($at, self::day($at)), $at);
        self::assertSame(0, TicketEntry::days($ticket->getEntries()));

        $ticket->show($parts['walk'], new Visit($at, self::day($at), out: true), $at);
        self::assertSame(1, TicketEntry::days($ticket->getEntries()));
        $ticket->takeBackLast($parts['walk'], $at);
        self::assertSame(0, TicketEntry::days($ticket->getEntries()), 'The finish was a mistake, the start was not.');
        self::assertCount(1, $ticket->getEntries());

        $other = self::ticket($occasion, [$kinds['visitor']], self::NOW);
        $other->show($parts['walk'], new Visit($at, self::day($at), anyway: true, out: true), $at);
        self::assertSame(1, TicketEntry::days($other->getEntries()), 'Nobody scanned them at the start.');
    }

    public function testWhoStandsAtTheDoorDecides(): void
    {
        [$occasion, $parts, $kinds] = self::occasion();
        $ticket = self::ticket($occasion, [$kinds['friday']], self::NOW);
        $at = new \DateTimeImmutable(self::NOW);
        $anyway = static fn (): Visit => new Visit($at, self::day($at), anyway: true);

        self::assertSame(Admission::Welcome, $ticket->show($parts['saturday'], $anyway(), $at));
        self::assertStringStartsWith('anyway ', (string) array_last($ticket->getEntries())?->getTurn());
        self::assertSame(Admission::Welcome, $ticket->show($parts['friday'], new Visit($at, self::day($at)), $at), 'Their own time is still there.');

        $ticket->moveTo(TicketState::Blocked, $at);
        self::assertSame(Admission::Blocked, $ticket->show($parts['friday'], $anyway(), $at), 'Somebody stopped it on purpose.');
    }

    public function testATicketKeepsWhatItCost(): void
    {
        [$occasion, , $kinds] = self::occasion();
        $kinds['friday']->sell(3500, null);
        $ticket = self::ticket($occasion, [$kinds['friday']], self::NOW);
        $kinds['friday']->sell(5000, null);

        $ticket->follow(new PlannedTicket($occasion, [$kinds['friday']], 'Somebody else'));
        self::assertSame(3500, $ticket->getWorthMinor(), 'Only a name changed.');
        $ticket->follow(new PlannedTicket($occasion, [$kinds['friday'], $kinds['drinks']]));
        self::assertSame(5000, $ticket->getWorthMinor());
    }

    /**
     * @return array<string, mixed>
     */
    private static function fixture(): array
    {
        return json_decode((string) file_get_contents(\dirname(__DIR__, 2) . '/Fixtures/door-cases.json'), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{Occasion, array<string, Part>, array<string, Kind>}
     */
    private static function occasion(): array
    {
        $fixture = self::fixture();
        $occasion = new Occasion('Harbour Days');
        $moment = static fn (?string $moment): ?\DateTimeImmutable => $moment === null ? null : new \DateTimeImmutable($moment);
        $parts = [];
        foreach ($fixture['parts'] as $row) {
            $part = $occasion->addPart($row['name']);
            $part->open($moment($row['from']), $moment($row['until']));
            $part->expectAtChosenTime($row['atChosenTime'], $row['minutesEarly'], $row['ownTimes'] ?? false);
            $part->watchWhoLeaves(Leaving::from($row['leaving']));
            $parts[$row['id']] = $part;
        }
        $kinds = [];
        foreach ($fixture['kinds'] as $row) {
            $kind = $occasion->addKind($row['id']);
            $kind->lastFor($row['daysValid']);
            foreach ($row['access'] as $access) {
                $kind->giveAccess($parts[$access['part']], $access['times'], Period::from($access['per']));
            }
            $kinds[$row['id']] = $kind;
        }

        return [$occasion, $parts, $kinds];
    }

    /**
     * @param list<Kind>     $kinds
     * @param list<TimeSlot> $slots
     */
    private static function ticket(Occasion $occasion, array $kinds, string $madeAt, array $slots = []): Ticket
    {
        return new PlannedTicket($occasion, $kinds, slots: $slots)->soldAtTheDoor(new DoorSale($kinds[0], 1, PaidWith::Cash, new \DateTimeImmutable($madeAt), null), 1);
    }

    /**
     * @param list<string> $turns
     */
    private static function use(Ticket $ticket, Part $part, array $turns, bool $left = false): void
    {
        $entries = new \ReflectionProperty(Ticket::class, 'entries')->getValue($ticket);
        foreach ($turns as $turn) {
            $at = new \DateTimeImmutable('2027-05-21T18:00:00+02:00');
            $entry = new TicketEntry($ticket, $part, new Visit($at, '2027-05-21'), $turn);
            $left ? $entry->follow(new Visit($at, '2027-05-21', out: true)) : null;
            $entries->add($entry);
        }
    }

    private static function day(\DateTimeImmutable $at): string
    {
        return new EventDay(new SiteClock(new FixedTimeZone('Europe/Amsterdam')))->of($at);
    }
}
