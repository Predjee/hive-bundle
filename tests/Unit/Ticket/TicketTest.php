<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ticket;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Ticket\Application\EventDay;
use Yiggle\Hive\Ticket\Domain\Admission;
use Yiggle\Hive\Ticket\Domain\EntryRule;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TicketTerms;
use Yiggle\Hive\Ticket\Domain\TicketCode;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Who comes in with a ticket, and how often.
 */
final class TicketTest extends TestCase
{
    public function testOneVisitIsOneVisit(): void
    {
        $terms = $this->terms(EntryRule::Once);
        $ticket = $this->ticket($terms);

        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-05-18 19:42'));
        self::assertSame(Admission::AlreadyIn, $this->show($ticket, $terms, '2027-05-19 19:42'));
        self::assertCount(1, $ticket->getEntries());
    }

    public function testAnEveningGoesOnAfterMidnight(): void
    {
        $terms = $this->terms(EntryRule::Daily, 2);
        $ticket = $this->ticket($terms);

        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-05-18 19:42'));
        self::assertSame(Admission::AlreadyIn, $this->show($ticket, $terms, '2027-05-19 01:10'));
        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-05-19 05:00'));
        self::assertSame(2, $ticket->days());
    }

    public function testASeasonPassComesAsOftenAsItLikesUntilItEnds(): void
    {
        $terms = $this->terms(EntryRule::Always);
        $terms->areValid(new \DateTimeImmutable('2027-04-01 00:00'), new \DateTimeImmutable('2027-10-31 18:00'));
        $ticket = $this->ticket($terms);

        self::assertSame(Admission::TooEarly, $this->show($ticket, $terms, '2027-03-31 12:00'));
        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-04-01 12:00'));
        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-04-01 12:00'), 'A camera reads the same ticket twice.');
        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-04-01 15:30'));
        self::assertSame(Admission::TooLate, $this->show($ticket, $terms, '2027-11-01 12:00'));
        self::assertCount(2, $ticket->getEntries());
        self::assertSame(1, $ticket->days());
    }

    public function testAMistakeIsTakenBackAndABlockedTicketStaysOut(): void
    {
        $terms = $this->terms(EntryRule::Once);
        $ticket = $this->ticket($terms);
        $this->show($ticket, $terms, '2027-05-18 19:42');
        $ticket->takeBackLastEntry(new \DateTimeImmutable());
        $ticket->takeBackLastEntry(new \DateTimeImmutable());
        self::assertSame(Admission::Welcome, $this->show($ticket, $terms, '2027-05-18 19:43'));

        $ticket->moveTo(TicketState::Blocked, new \DateTimeImmutable());
        self::assertSame(Admission::Blocked, $this->show($ticket, $terms, '2027-05-18 19:44'));
        $ticket->moveTo(TicketState::Cancelled, new \DateTimeImmutable());
        self::assertSame(Admission::Cancelled, $this->show($ticket, $terms, '2027-05-18 19:44'));
    }

    public function testACodeIsReadHoweverItIsTyped(): void
    {
        $code = TicketCode::draw();

        self::assertMatchesRegularExpression('/^' . TicketCode::PATTERN . '$/', $code);
        self::assertNotSame($code, TicketCode::draw());
        self::assertSame($code, TicketCode::written(' ' . strtolower(str_replace('-', ' ', $code)) . "\n"));
    }

    public function testTicketsDoNotEndBeforeTheyStart(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->terms(EntryRule::Once)->areValid(new \DateTimeImmutable('2027-05-19'), new \DateTimeImmutable('2027-05-18'));
    }

    private function terms(EntryRule $rule, ?int $goal = null): TicketTerms
    {
        $terms = new TicketTerms(new Form('walk'));
        $terms->letIn($rule, $goal);

        return $terms;
    }

    private function ticket(TicketTerms $terms): Ticket
    {
        return new Ticket(new Submission(Form::of($terms->getForm()), 'jan'), 1, new \DateTimeImmutable());
    }

    private function show(Ticket $ticket, TicketTerms $terms, string $at): Admission
    {
        $moment = new \DateTimeImmutable($at);

        return $ticket->comeIn($terms, new EventDay(new SiteClock())->of($moment), $moment, null, $moment);
    }
}
