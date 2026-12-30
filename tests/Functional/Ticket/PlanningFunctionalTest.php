<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Form\Application\OptionSource\OptionRequest;
use Yiggle\Hive\Form\Application\OptionSource\SourceOption;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ticket\Application\Offer\TimeOptions;
use Yiggle\Hive\Ticket\Application\TicketLinkInterface;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;

/**
 * A park where people come on a day, with a water park in it where they come at a time.
 */
final class PlanningFunctionalTest extends TicketFunctionalTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $park;

    private string $water;

    private string $day;

    private string $next;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $event = $this->event([[
            'id' => 'park',
            'name' => 'Park',
            'atChosenTime' => true,
        ], [
            'id' => 'water',
            'name' => 'Water park',
            'atChosenTime' => true,
            'ownTimes' => true,
        ]], [[
            'name' => 'Adult',
            'price' => 30,
            'opens' => ['park'],
        ], [
            'name' => 'Swim',
            'price' => 7,
            'extra' => true,
            'opens' => ['water'],
        ]]);
        $this->park = $this->json('PUT', self::EVENTS . '/' . $event['id'], [
            ...$event,
            'changeHours' => 2,
        ]);
        $this->water = (string) $this->park['parts'][1]['id'];
        $this->day = new \DateTimeImmutable('+3 days')->format('Y-m-d');
        $this->next = new \DateTimeImmutable('+4 days')->format('Y-m-d');
    }

    public function testTheUsualWeekGoesOnAndAPeriodDiffers(): void
    {
        $holidays = [new \DateTimeImmutable('+10 days')->format('Y-m-d'), new \DateTimeImmutable('+16 days')->format('Y-m-d')];
        $plan = $this->save([
            $this->usual([
                'starts' => '10:00',
                'ends' => '18:00',
                'places' => 100,
            ]),
            self::period($holidays[0], $holidays[1], [
                'starts' => '09:00',
                'ends' => '20:00',
                'places' => 200,
                'surcharge' => 7.5,
            ]),
            self::period($this->day, $this->day, null),
        ]);
        // Today counts until it closes.
        $today = new \DateTimeImmutable() < new \DateTimeImmutable('18:00') ? 1 : 0;
        self::assertSame(364 + $today, $plan['added'], 'A year ahead, without the day it is closed.');

        self::assertSame([], $this->on($this->day));
        self::assertEquals(['10:00', 100, 0], $this->on($this->next)[0]);
        self::assertEquals(['09:00', 200, 7.5], $this->on($holidays[1])[0]);

        $open = array_values(array_filter($plan['rules'], fn (array $rule): bool => $rule['from'] !== $this->day));
        self::assertSame(1, $this->save($open)['added'], 'Only the day that is open again.');
        self::assertCount(1, $this->on($this->day));
    }

    public function testATimeChangedByHandStaysThatWay(): void
    {
        $this->save([
            $this->usual([
                'starts' => '10:00',
                'ends' => '18:00',
                'places' => 100,
            ])]);
        $slot = $this->times($this->day)[0];
        $this->json('PUT', self::EVENTS . '/' . $this->park['id'] . '/times/' . $slot['id'], [
            'places' => 5,
            'from' => $this->day . 'T11:00',
            'until' => $this->day . 'T18:00',
        ]);

        self::assertSame(0, $this->save($this->rules())['added'], 'It is that same time.');
        self::assertEquals([['11:00', 5, 0]], $this->on($this->day));
    }

    public function testACopyHasThePlanningOfTheEvent(): void
    {
        $hours = [
            'starts' => '10:00',
            'ends' => '18:00',
            'places' => 100,
            'surcharge' => 7.5,
        ];
        $this->save([$this->usual($hours), self::period($this->day, $this->day, null)]);
        $this->plan($this->park, $this->next, [
            'starts' => '11:00',
            'ends' => '12:00',
            'places' => 20,
        ], part: $this->water);

        $copy = $this->json('POST', self::EVENTS, [
            ...$this->park,
            'id' => null,
            'copyOf' => $this->park['id'],
            'title' => 'Next year',
            'parts' => array_map(static fn (array $part): array => [
                ...$part,
                'copyOf' => $part['id'],
            ], $this->park['parts']),
        ]);
        $original = $this->park;
        $this->park = $copy;

        self::assertNotSame($original['parts'][1]['id'], $copy['parts'][1]['id']);
        self::assertSame([], $this->on($this->day), 'Closed there too.');
        self::assertEquals([['10:00', 100, 7.5]], $this->on($this->next));
        $water = $this->json('GET', self::EVENTS . '/' . $copy['id'] . '/plan?part=' . $copy['parts'][1]['id'])['rules'];
        self::assertSame(['11:00', 20], [$water[0]['hours'][0]['starts'], $water[0]['hours'][0]['places']]);
        self::assertSame($this->next, $water[0]['from']);
    }

    public function testWhatTheScreenSendsWrongIsRefused(): void
    {
        foreach ([
            [
                ...$this->usual([
                    'starts' => '10:00',
                    'ends' => '18:00',
                    'minutes' => 2,
                ])],
            [
                ...$this->usual([
                    'starts' => '10:00',
                    'ends' => '25:00',
                ])],
            [
                ...self::period('', '', null),
                'name' => 'Holidays',
            ],
            [...self::period($this->next, $this->day, null)],
            [
                ...self::period($this->day, $this->day, null),
                'name' => '',
            ],
        ] as $rule) {
            $this->client->jsonRequest('PUT', self::EVENTS . '/' . $this->park['id'] . '/plan', [
                'rules' => [$rule],
            ]);
            self::assertResponseStatusCodeSame(422);
        }
    }

    public function testAPartyGoesOnUntilTheNextMorning(): void
    {
        $this->plan($this->park, $this->day, [
            'starts' => '22:00',
            'ends' => '02:00',
        ]);
        $time = $this->times($this->day)[0];
        self::assertStringStartsWith($this->next . 'T02:00', $time['until']);
    }

    public function testOneTicketHasTheDayAndATimeForTheWaterPark(): void
    {
        [$first, $second] = $this->familyWithSwim();
        $tickets = $this->tickets();
        self::assertCount(2, $tickets);
        self::assertSame([$first, null], array_map(static fn (Ticket $ticket): ?string => ($ticket->getPartSlots()[0] ?? null)?->getId(), $tickets), 'Mia does not swim.');
        self::assertSame([1, 0], $this->takenAt($this->day));

        $door = $this->atTheDoorOf($this->park['id']);
        $listed = $this->json('GET', $door . '/' . $tickets[0]->getId() . '/time?part=' . $this->water);
        self::assertSame([$second], array_column($listed['times'], 'id'), 'On the day they come.');
        $moved = $this->json('PUT', $door . '/' . $tickets[0]->getId() . '/time', [
            'time' => $second,
        ])['tickets'][0];
        self::assertSame($this->water, $moved['partSlots'][0]['part']);
        self::assertSame([0, 1], $this->takenAt($this->day));
    }

    public function testAnotherDayTakesTheWaterParkAlong(): void
    {
        $this->familyWithSwim();
        $page = $this->client->request('GET', $this->page());
        self::assertCount(2, $page->filter('.hive-ticket__change'), 'The day of both, and the time of who swims.');
        $page = $this->client->submit($page->filter('.hive-ticket__change form')->form(), [
            'day' => $this->next,
        ]);
        $this->client->submit($page->filter('.hive-ticket__change form')->eq(1)->form());
        self::assertResponseStatusCodeSame(303);

        $jan = $this->tickets()[0];
        self::assertSame([$this->next . ' 10:00', $this->next . ' 12:00'], array_map(static fn (TimeSlot $slot): string => $slot->getStartsAt()->format('Y-m-d H:i'), $jan->getSlots()));
        self::assertSame([[0, 0], [1, 0]], [$this->takenAt($this->day), $this->takenAt($this->next)]);
    }

    public function testATicketAtTheDoorHasBothTimes(): void
    {
        $this->familyWithSwim();
        $door = $this->atTheDoorOf($this->park['id']);
        [$first] = array_column($this->times($this->day, $this->water), 'id');
        $this->json('POST', $door . '/sales', [
            'kind' => self::kindOf($this->park, 'Swim'),
            'times' => [$this->times($this->day)[0]['id'], $first],
        ]);
        self::assertSame([2, 0], $this->takenAt($this->day));

        $this->client->jsonRequest('POST', $door . '/sales', [
            'kind' => self::kindOf($this->park, 'Adult'),
            'times' => [$first],
        ]);
        self::assertResponseStatusCodeSame(422, 'It does not open the water park.');
    }

    public function testTimesThatRunThroughEachOtherCountTogether(): void
    {
        $rules = [$this->usual([
            'starts' => '10:00',
            'ends' => '12:00',
            'minutes' => 30,
            'places' => 4,
        ])];
        $plan = $this->json('PUT', self::EVENTS . '/' . $this->park['id'] . '/plan', [
            'rules' => $rules,
            'crowd' => [
                'most' => 5,
                'stay' => 60,
            ],
        ]);
        self::assertSame([
            'most' => 5,
            'stay' => 60,
        ], $plan['crowd']);
        self::assertSame(5, $this->save($plan['rules'])['crowd']['most'], 'It stays when nothing is said about it.');

        $door = $this->atTheDoorOf($this->park['id']);
        $times = array_column($this->times($this->day), 'id');
        $sale = fn (int $time, int $quantity): array => [
            'kind' => self::kindOf($this->park, 'Adult'),
            'times' => [$times[$time]],
            'quantity' => $quantity,
        ];
        $this->json('POST', $door . '/sales', $sale(0, 3));
        self::assertSame([1, 2, 4, 4], array_column($this->times($this->day), 'left'), 'Who came at 10:00 is there until 11:00.');

        $this->json('POST', $door . '/sales', $sale(1, 2));
        self::assertSame([0, 0, 3, 4], array_column($this->times($this->day), 'left'));
        $this->client->jsonRequest('POST', $door . '/sales', $sale(1, 1));
        self::assertResponseStatusCodeSame(422, 'That time has two places, and nobody fits in.');
        $this->json('POST', $door . '/sales', $sale(2, 3));
        self::assertSame([0, 0, 0, 2], array_column($this->times($this->day), 'left'));
    }

    public function testAPartHasAMaximumOfItsOwnThatTheSiteKeeps(): void
    {
        $this->json('PUT', self::EVENTS . '/' . $this->park['id'] . '/plan?part=' . $this->water, [
            'rules' => [],
            'crowd' => [
                'most' => 1,
                'stay' => 180,
            ],
        ]);
        $this->familyWithSwim();

        self::assertSame([1, 0], $this->takenAt($this->day));
        self::assertSame([0, 0], array_column($this->times($this->day, $this->water), 'left'), 'Jan is still in the water at the second time.');
        self::assertSame([48], array_column($this->times($this->day), 'left'), 'The park has no maximum.');
        $page = $this->client->request('GET', $this->page());
        $page = $this->client->submit($page->filter('.hive-ticket__change form')->eq(1)->form());
        $this->client->submit(($page->filter('select[name="time"]')->closest('form') ?? self::fail('No other time.'))->form(), [
            'time' => $this->times($this->day, $this->water)[1]['id'],
        ]);
        self::assertSame([0, 1], $this->takenAt($this->day), 'Whoever moves does not stand in their own way.');
    }

    public function testATimeSaysWhatItIsAtTheSameTimeAs(): void
    {
        $event = $this->event([[
            'id' => 'swim',
            'name' => 'Pool',
            'atChosenTime' => true,
            'ownTimes' => true,
        ], [
            'id' => 'climb',
            'name' => 'Climbing wall',
            'atChosenTime' => true,
            'ownTimes' => true,
        ]], [[
            'name' => 'Both',
            'opens' => ['swim', 'climb'],
        ]]);
        [$pool, $wall] = array_column($event['parts'], 'id');
        foreach ([$pool, $wall] as $part) {
            $this->plan($event, $this->day, [
                'starts' => '10:00',
                'ends' => '12:00',
                'minutes' => 60,
            ], part: $part);
        }
        $this->form([
            'first' => [
                'pool' => self::choiceOf('ticket_times:' . $pool),
            ],
            'second' => [
                'wall' => self::choiceOf('ticket_times:' . $wall),
            ],
        ]);
        $form = $this->em->find(Form::class, 'park') ?? self::fail();
        $options = self::getContainer()->get(TimeOptions::class);
        self::assertInstanceOf(TimeOptions::class, $options);
        $all = $options->options($pool, new OptionRequest('en', $form));
        $hints = array_map(static fn (SourceOption $option): ?string => $option->hint, $options->options($wall, new OptionRequest('en', $form, [
            'first' => [
                'pool' => $all[1]->value,
            ],
        ])));

        self::assertNull($hints[0], 'One after the other.');
        self::assertStringStartsWith('At the same time as Pool, 11:00', (string) $hints[1]);
    }

    public function testATimeOfOnePartIsNotCalledOffByItself(): void
    {
        [$first] = $this->familyWithSwim();
        $news = [
            'subject' => 'Slide closed',
            'text' => 'Come at another time.',
            'time' => $first,
        ];
        $this->client->jsonRequest('POST', self::EVENTS . '/' . $this->park['id'] . '/news', [
            ...$news,
            'callsOff' => true,
        ]);
        self::assertResponseStatusCodeSame(422);
        $before = \count($this->mails);
        $this->json('POST', self::EVENTS . '/' . $this->park['id'] . '/news', $news);
        self::assertCount($before + 1, $this->mails);
    }

    /**
     * Jan swims at the first of two times, Mia does not.
     *
     * @return array{string, string} the times of the water park that day
     */
    private function familyWithSwim(): array
    {
        $this->plan($this->park, $this->day, [
            'starts' => '10:00',
            'ends' => '18:00',
            'places' => 50,
        ], $this->next);
        $this->plan($this->park, $this->day, [
            'starts' => '12:00',
            'ends' => '16:00',
            'minutes' => 120,
            'places' => 10,
        ], $this->next, $this->water);
        [$first, $second] = array_column($this->times($this->day, $this->water), 'id');
        $this->form([
            'step' => [
                'email' => ['email', []],
                'day' => self::choiceOf('ticket_times:' . $this->park['id']),
                'time' => self::choiceOf('ticket_times:' . $this->water),
                'people' => ['repeatable_group', [
                    'rowFields' => [[
                        'type' => 'text',
                        'name' => 'name',
                        'label' => 'Name',
                    ], [
                        'type' => 'choice_with_price',
                        'name' => 'ticket',
                        'label' => 'Ticket',
                        'multiple' => true,
                        'optionSource' => 'tickets:' . $this->park['id'],
                    ]],
                ]],
            ],
        ]);
        $this->register([
            'step' => [
                'email' => bin2hex(random_bytes(4)) . '@example.test',
                'day' => $this->times($this->day)[0]['id'],
                'time' => $first,
                'people' => [[
                    'name' => 'Jan',
                    'ticket' => [self::kindOf($this->park, 'Adult'), self::kindOf($this->park, 'Swim')],
                ], [
                    'name' => 'Mia',
                    'ticket' => [self::kindOf($this->park, 'Adult')],
                ]],
            ],
        ]);

        return [$first, $second];
    }

    /**
     * @param array<string, mixed> $hours
     *
     * @return array<string, mixed>
     */
    private function usual(array $hours): array
    {
        return [
            'usual' => true,
            'hours' => self::everyDay($hours),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rules
     *
     * @return array<string, mixed>
     */
    private function save(array $rules): array
    {
        return $this->json('PUT', self::EVENTS . '/' . $this->park['id'] . '/plan', [
            'rules' => $rules,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rules(): array
    {
        return $this->json('GET', self::EVENTS . '/' . $this->park['id'] . '/plan')['rules'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function times(string $day, ?string $part = null): array
    {
        return array_values(array_filter($this->json('GET', self::EVENTS . '/' . $this->park['id'] . '/times?from=' . $day . '&until=' . $day)['times'], static fn (array $time): bool => $time['part'] === $part));
    }

    /**
     * @return list<array{string, int|null, float|int}> when it starts, its places and what it costs more
     */
    private function on(string $day): array
    {
        return array_map(static fn (array $time): array => [substr((string) $time['from'], 11, 5), $time['places'], $time['surcharge']], $this->times($day));
    }

    /**
     * @return list<int> at the times of the water park
     */
    private function takenAt(string $day): array
    {
        return array_column($this->times($day, $this->water), 'taken');
    }

    private function page(): string
    {
        $link = self::getContainer()->get(TicketLinkInterface::class);
        self::assertInstanceOf(TicketLinkInterface::class, $link);

        return (string) $link->of($this->tickets()[0]->getSubmission() ?? self::fail());
    }
}
