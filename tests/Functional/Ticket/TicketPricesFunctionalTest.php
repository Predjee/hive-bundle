<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * What a ticket costs depends on when somebody comes and when they buy it, and some only go with another.
 */
final class TicketPricesFunctionalTest extends TicketFunctionalTestCase
{
    public function testABusyDayCostsMore(): void
    {
        $event = $this->park();
        [$quiet, $busy] = $this->times($event);
        $this->form([
            'when' => [
                'email' => ['email', []],
                'time' => self::choiceOf('ticket_times:' . $event['id']),
            ],
            'who' => [
                'people' => ['repeatable_group', [
                    'rowFields' => [[
                        'type' => 'text',
                        'name' => 'name',
                        'label' => 'Name',
                    ], [
                        'type' => 'choice_with_price',
                        'name' => 'ticket',
                        'label' => 'Ticket',
                        'optionSource' => 'tickets:' . $event['id'],
                    ]],
                ]],
            ],
        ]);
        $this->client->getCookieJar()->clear();
        $page = $this->client->request('GET', '/_hive/form/park');
        self::assertStringContainsString('€7.50 more per ticket', $page->filter('option[value="' . $busy . '"]')->text());
        self::assertStringNotContainsString('per ticket', $page->filter('option[value="' . $quiet . '"]')->text());

        foreach ([$quiet, $busy] as $time) {
            $this->register([
                'when' => [
                    'email' => bin2hex(random_bytes(4)) . '@example.test',
                    'time' => $time,
                ],
                'who' => [
                    'people' => [[
                        'name' => 'Jan',
                        'ticket' => self::kindOf($event, 'Adult'),
                    ], [
                        'name' => 'Mia',
                        'ticket' => self::kindOf($event, 'Toddler'),
                    ]],
                ],
            ]);
        }

        $totals = array_map(static fn (Submission $submission): ?int => $submission->getTotalAmountMinor(), $this->em->getRepository(Submission::class)->findBy([], [
            'createdAt' => 'ASC',
        ]));
        self::assertSame([3000, 3750], $totals, 'What is free stays free.');
        self::assertSame([3000, 0, 3750, 0], array_map(static fn (Ticket $ticket): int => $ticket->getWorthMinor(), $this->tickets()));

        $door = $this->atTheDoorOf($event['id']);
        $this->json('POST', $door . '/sales', [
            'kind' => self::kindOf($event, 'Adult'),
            'times' => [$busy],
            'quantity' => 2,
            'paidWith' => 'cash',
        ]);
        self::assertSame(7500, $this->json('GET', $door . '/sales')['today']['cash']['minor']);
    }

    public function testATimeMovesWithEverybodyWhoHasATicketForIt(): void
    {
        $event = $this->park();
        [$first, $second] = $this->times($event);
        $door = $this->atTheDoorOf($event['id']);
        $this->json('POST', $door . '/sales', [
            'kind' => self::kindOf($event, 'Adult'),
            'times' => [$first],
        ]);
        $this->em->getConnection()->executeStatement("UPDATE hive_tickets SET changed_at = '2020-01-01 00:00:00'");
        $day = new \DateTimeImmutable('+3 days')->format('Y-m-d');
        $times = self::EVENTS . '/' . $event['id'] . '/times';

        $moved = $this->json('PUT', $times . '/' . $first, [
            'places' => 10,
            'from' => $day . 'T18:00',
            'until' => $day . 'T19:00',
        ])['times'][0];

        self::assertStringStartsWith($day . 'T18:00', $moved['from']);
        $heard = $this->json('GET', $door . '/list?since=' . urlencode(new \DateTimeImmutable('-1 minute')->format(\DATE_ATOM)))['tickets'];
        self::assertStringContainsString($day, $heard[0]['slot']['from'], 'Every door hears it.');
        $this->client->jsonRequest('PUT', $times . '/' . $second, [
            'from' => $day . 'T18:00',
            'until' => $day . 'T19:00',
        ]);
        self::assertResponseStatusCodeSame(422, 'That time is there already.');
        $this->client->jsonRequest('PUT', $times . '/' . $second, [
            'from' => $day . 'T18:00',
            'until' => $day . 'T17:00',
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testAParkSellsADay(): void
    {
        $event = $this->park();
        $this->plan($event, new \DateTimeImmutable('+1 day')->format('Y-m-d'), [
            'starts' => '00:00',
            'ends' => '23:59',
        ]);
        $this->form([
            'step' => [
                'day' => self::choiceOf('ticket_times:' . $event['id']),
            ],
        ]);

        self::assertStringEndsWith(new \DateTimeImmutable('+1 day')->format('Y'), $this->client->request('GET', '/_hive/form/park')->filter('select option')->last()->text(), 'Without hours.');
    }

    public function testAnExtraOnlyGoesWithATicket(): void
    {
        $event = $this->event([[
            'id' => 'park',
            'name' => 'Park',
        ], [
            'id' => 'water',
            'name' => 'Water park',
        ]], [[
            'name' => 'Day',
            'opens' => ['park'],
        ], [
            'name' => 'Water',
            'opens' => ['water'],
            'extra' => true,
            'needsTicket' => true,
        ]]);
        $this->form([
            'step' => [
                'email' => ['email', []],
                'ticket' => self::choiceOf('tickets:' . $event['id']),
                'more' => self::choiceOf('tickets:' . $event['id']),
            ],
        ]);
        $answers = static fn (string $first, string $second): array => [
            'step' => [
                'email' => bin2hex(random_bytes(4)) . '@example.test',
                'ticket' => self::kindOf($event, $first),
                'more' => self::kindOf($event, $second),
            ],
        ];

        try {
            $this->register($answers('Water', 'Water'));
            self::fail('There is no ticket with it.');
        } catch (\RuntimeException $refused) {
            self::assertStringContainsString('Water only goes with a ticket', $refused->getMessage());
        }
        self::assertSame([], $this->tickets());
        $this->register($answers('Day', 'Water'));
        self::assertSame(['Day, Water'], array_map(static fn (Ticket $ticket): ?string => $ticket->getLabel(), $this->tickets()), 'Both on one code.');
    }

    public function testASchoolRegistersEverybodyAtOnce(): void
    {
        $event = $this->event([[
            'id' => 'walk',
            'name' => 'Walk',
        ]], [[
            'name' => 'Five',
            'opens' => ['walk'],
        ]]);
        $this->form([
            'step' => [
                'people' => ['repeatable_group', [
                    'takesList' => true,
                    'rowFields' => [[
                        'type' => 'text',
                        'name' => 'name',
                        'label' => 'Name',
                    ], [
                        'type' => 'choice_with_price',
                        'name' => 'ticket',
                        'label' => 'Distance',
                        'optionSource' => 'tickets:' . $event['id'],
                    ]],
                ]],
            ],
        ]);
        $list = $this->client->request('GET', '/_hive/form/park')->filter('[data-controller="yiggle--hive-bundle--row-list"]');
        self::assertStringContainsString('in this order: Name, Distance.', $list->text());
        self::assertSame('200', $list->attr('data-yiggle--hive-bundle--row-list-most-value'));
        self::assertNotNull($list->attr('hidden'), 'Without JavaScript it does nothing.');

        $this->register([
            'step' => [
                'people' => array_map(static fn (int $number): array => [
                    'name' => 'Pupil ' . $number,
                    'ticket' => self::kindOf($event, 'Five'),
                ], range(1, 120)),
            ],
        ]);
        self::assertCount(120, $this->tickets());
    }

    public function testAnEarlyPriceEnds(): void
    {
        $event = $this->event([[
            'id' => 'hall',
            'name' => 'Hall',
        ]], [[
            'name' => 'Early',
            'opens' => ['hall'],
            'saleUntil' => new \DateTimeImmutable('-1 day')->format('Y-m-d\TH:i'),
        ], [
            'name' => 'Late',
            'opens' => ['hall'],
            'saleFrom' => new \DateTimeImmutable('+1 day')->format('Y-m-d\TH:i'),
        ], [
            'name' => 'Now',
            'opens' => ['hall'],
        ]]);
        $this->form([
            'step' => [
                'ticket' => self::choiceOf('tickets:' . $event['id']),
            ],
        ]);

        self::assertSame(['', self::kindOf($event, 'Now')], $this->client->request('GET', '/_hive/form/park')->filter('select option')->extract(['value']));
        $door = $this->atTheDoorOf($event['id']) . '/sales';
        self::assertSame(['Now'], array_column($this->json('GET', $door)['kinds'], 'name'));
        $this->client->jsonRequest('POST', $door, [
            'kind' => self::kindOf($event, 'Early'),
        ]);
        self::assertResponseStatusCodeSame(422);
        $this->client->jsonRequest('PUT', self::EVENTS . '/' . $event['id'], [
            ...$event,
            'kinds' => [[
                ...$event['kinds'][0],
                'saleFrom' => '2027-02-01T00:00',
                'saleUntil' => '2027-01-01T00:00',
            ]],
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    /**
     * @return array<string, mixed>
     */
    private function park(): array
    {
        return $this->event([[
            'id' => 'gate',
            'name' => 'Gate',
            'atChosenTime' => true,
        ]], [[
            'name' => 'Adult',
            'price' => 30,
            'opens' => ['gate'],
        ], [
            'name' => 'Toddler',
            'price' => 0,
            'opens' => ['gate'],
        ]]);
    }

    /**
     * Two hours of tomorrow, the second of which costs more.
     *
     * @param array<string, mixed> $event
     *
     * @return array{string, string}
     */
    private function times(array $event): array
    {
        $times = self::EVENTS . '/' . $event['id'] . '/times';
        $tomorrow = new \DateTimeImmutable('+1 day')->format('Y-m-d');
        $quiet = [
            'starts' => '10:00',
            'ends' => '11:00',
            'places' => 20,
        ];
        self::assertSame(2, $this->json('PUT', self::EVENTS . '/' . $event['id'] . '/plan', [
            'rules' => [[
                ...self::period($tomorrow, $tomorrow, null),
                'hours' => [...self::everyDay($quiet), ...self::everyDay([
                    ...$quiet,
                    'starts' => '11:00',
                    'ends' => '12:00',
                    'surcharge' => 7.5,
                ])],
            ]],
        ])['added']);
        $made = $this->json('GET', $times)['times'];
        self::assertEquals([0, 7.5], array_column($made, 'surcharge'));

        return [$made[0]['id'], $made[1]['id']];
    }
}
