<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Application\TicketMaker;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * Somebody who cannot come at the time they chose comes at another.
 */
final class OtherTimeFunctionalTest extends TicketFunctionalTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $event;

    /**
     * @var list<string>
     */
    private array $times;

    private string $day;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $event = $this->event([[
            'id' => 'gate',
            'name' => 'Gate',
            'atChosenTime' => true,
        ]], [[
            'name' => 'Day',
            'opens' => ['gate'],
        ]]);
        $this->event = $this->json('PUT', self::EVENTS . '/' . $event['id'], [
            ...$event,
            'changeHours' => 24,
        ]);
        $this->day = new \DateTimeImmutable('+3 days')->format('Y-m-d');
        $times = self::EVENTS . '/' . $this->event['id'] . '/times';
        $this->json('POST', $times, [
            'from' => $this->day,
            'starts' => '10:00',
            'ends' => '13:00',
            'minutes' => 60,
            'places' => 3,
        ]);
        $this->times = array_column($this->json('GET', $times)['times'], 'id');
        $this->json('PUT', $times . '/' . $this->times[2], [
            'places' => 3,
            'surcharge' => 5,
        ]);
        $this->form([
            'step' => [
                'email' => ['email', []],
                'time' => self::choiceOf('ticket_times:' . $this->event['id']),
                'people' => ['repeatable_group', [
                    'rowFields' => [[
                        'type' => 'text',
                        'name' => 'name',
                        'label' => 'Name',
                    ], [
                        'type' => 'choice_with_price',
                        'name' => 'ticket',
                        'label' => 'Ticket',
                        'optionSource' => 'tickets:' . $this->event['id'],
                    ]],
                ]],
            ],
        ]);
        $this->register([
            'step' => [
                'email' => bin2hex(random_bytes(4)) . '@example.test',
                'time' => $this->times[0],
                'people' => array_map(fn (string $name): array => [
                    'name' => $name,
                    'ticket' => $this->event['kinds'][0]['id'],
                ], ['Jan', 'Mia']),
            ],
        ]);
    }

    public function testAFamilyMovesByItself(): void
    {
        $page = $this->client->request('GET', $this->page());
        self::assertSame('Come at another time with all 2', $page->filter('.hive-ticket__change summary')->text());
        $page = $this->client->submit($page->filter('.hive-ticket__change form')->form(), [
            'day' => $this->day,
        ]);
        self::assertSame([$this->times[1]], $page->filter('.hive-ticket__change option')->extract(['value']), 'Not the one they have, nor the one that costs more.');
        $before = \count(self::getMailerMessages());

        $this->client->submit($page->filter('.hive-ticket__change form')->last()->form());

        self::assertResponseStatusCodeSame(303);
        self::assertSame([$this->times[1], $this->times[1]], $this->chosen());
        self::assertSame([0, 2, 0], $this->taken());
        $mail = \array_slice(self::getMailerMessages(), $before)[0] ?? null;
        self::assertInstanceOf(Email::class, $mail);
        self::assertStringContainsString('Another time for Park', (string) $mail->getSubject());

        $maker = self::getContainer()->get(TicketMaker::class);
        self::assertInstanceOf(TicketMaker::class, $maker);
        $maker->bringUpToDate($this->tickets()[0]->getSubmission() ?? self::fail());
        self::assertSame([$this->times[1], $this->times[1]], $this->chosen(), 'A corrected name does not put the old time back.');
    }

    public function testItIsNotForWhoIsTooLateOrCameAlready(): void
    {
        $this->json('PUT', self::EVENTS . '/' . $this->event['id'], [
            ...$this->event,
            'changeHours' => 24 * 7,
        ]);
        self::assertCount(0, $this->client->request('GET', $this->page())->filter('.hive-ticket__change'));
        $this->client->request('POST', $this->page(), [
            'ticket' => $this->tickets()[0]->getId(),
            'time' => $this->times[1],
        ]);
        self::assertSame([$this->times[0], $this->times[0]], $this->chosen());
    }

    public function testTheDoorMovesOneOfThemAndNotIntoAFullTime(): void
    {
        $door = '/admin/api/hive/tickets/' . $this->event['id'];
        [$jan, $mia] = $this->tickets();
        $offer = $this->json('GET', $door . '/' . $jan->getId() . '/time?day=' . $this->day);
        self::assertSame([2, [$this->times[1], $this->times[2]], [0, 500]], [$offer['people'], array_column($offer['times'], 'id'), array_column($offer['times'], 'dearer')]);

        $moved = $this->json('PUT', $door . '/' . $jan->getId() . '/time', [
            'time' => $this->times[2],
        ]);
        self::assertSame(['Jan'], array_column($moved['tickets'], 'name'));
        self::assertSame([1, 0, 1], $this->taken());

        $this->json('POST', $door . '/sales', [
            'kind' => $this->event['kinds'][0]['id'],
            'time' => $this->times[1],
            'quantity' => 3,
        ]);
        $this->client->jsonRequest('PUT', $door . '/' . $mia->getId() . '/time', [
            'time' => $this->times[1],
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame([1, 3, 1], $this->taken());
        $this->json('PUT', $door . '/' . $mia->getId() . '/time', [
            'time' => $this->times[2],
        ]);
        self::assertSame([0, 3, 2], $this->taken(), 'Each takes a place of their own, also from one registration.');
    }

    private function page(): string
    {
        $link = self::getContainer()->get(TicketLinkInterface::class);
        self::assertInstanceOf(TicketLinkInterface::class, $link);

        return (string) $link->of($this->tickets()[0]->getSubmission() ?? self::fail());
    }

    /**
     * @return list<string|null>
     */
    private function chosen(): array
    {
        return array_map(static fn (Ticket $ticket): ?string => $ticket->getSlot()?->getId(), $this->tickets());
    }

    /**
     * @return list<int>
     */
    private function taken(): array
    {
        return array_column($this->json('GET', self::EVENTS . '/' . $this->event['id'] . '/times')['times'], 'taken');
    }
}
