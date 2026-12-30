<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\Step;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\TicketTestKernel;
use Yiggle\Hive\Tests\Support\Submission\WebsiteFlowWalker;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * Several kinds of tickets, each with what it opens, chosen in a form or sold at the door.
 */
final class TicketKindsFunctionalTest extends FunctionalTestCase
{
    use AtTheDoor;
    use PlansTimes;

    private const string EVENTS = '/admin/api/hive/ticket-events';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    public function testEverybodyChoosesAKindAndADoorKnowsWhatItOpens(): void
    {
        $event = $this->festival();
        $this->form($event['id']);
        $this->register([['Jan', 'friday'], ['Mia', 'weekend']], $event);

        self::assertSame([['Jan', 'Friday'], ['Mia', 'Weekend']], array_map(static fn (Ticket $ticket): array => [$ticket->getHolder(), $ticket->getLabel()], $this->tickets()));
        [$jan, $mia] = $this->tickets();
        self::assertSame('not_included', $this->letIn($event, $jan, 1)['admission'], 'A ticket for Friday on Saturday.');
        self::assertSame('welcome', $this->letIn($event, $mia, 1)['admission']);
        self::assertSame('welcome', $this->letIn($event, $jan, 1, true)['admission'], 'Whoever stands there decides.');
        self::assertSame(3500 + 6000, $this->em->getRepository(Submission::class)->findAll()[0]->getTotalAmountMinor(), 'Each pays the price of the kind.');
    }

    public function testAKindIsSoldOutForEverybodyAtOnce(): void
    {
        $event = $this->festival();
        $this->form($event['id']);
        $this->register([['Jan', 'friday'], ['Mia', 'friday']], $event);
        $door = $this->atTheDoorOf($event['id']);

        self::assertSame(1, $this->json('GET', $door . '/sales')['kinds'][0]['left'], 'Three places, two of them on the site.');
        $sold = $this->json('POST', $door . '/sales', [
            'kind' => $event['kinds'][0]['id'],
            'quantity' => 1,
            'paidWith' => 'cash',
        ]);
        self::assertSame('Friday', $sold['tickets'][0]['label']);
        self::assertSame([
            'tickets' => 1,
            'minor' => 3500,
        ], $this->json('GET', $door . '/sales')['today']['cash']);
        $this->client->jsonRequest('POST', $door . '/sales', [
            'kind' => $event['kinds'][0]['id'],
            'quantity' => 1,
            'paidWith' => 'cash',
        ]);
        self::assertResponseStatusCodeSame(422);

        $this->client->getCookieJar()->clear();
        $page = $this->client->request('GET', '/_hive/form/festival');
        self::assertSame('disabled', $page->filter('option[value="' . $event['kinds'][0]['id'] . '"]')->attr('disabled'));

        $this->client->request('GET', (string) preg_replace('#^http://localhost#', '', (string) $sold['page']));
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, '.hive-ticket__picture svg');

        $this->json('DELETE', $door . '/sales/' . $sold['sale']);
        self::assertSame(1, $this->json('GET', $door . '/sales')['kinds'][0]['left'], 'Taken back, somebody else can have it.');
        self::assertSame(0, $this->json('GET', $door . '/sales')['today']['cash']['tickets']);
    }

    public function testAFamilyTakesAPlaceEachAtTheTimeItChoseOnce(): void
    {
        $event = $this->json('POST', self::EVENTS, [
            'title' => 'Park',
            'parts' => [[
                'id' => 'gate',
                'name' => 'Gate',
                'atChosenTime' => true,
                'minutesEarly' => 15,
            ]],
            'kinds' => [[
                'id' => 'day',
                'name' => 'Day ticket',
                'price' => 0,
                'access' => [[
                    'part' => 'gate',
                    'times' => 1,
                    'per' => 'total',
                ]],
            ]],
        ]);
        $tomorrow = new \DateTimeImmutable('+1 day')->format('Y-m-d');
        $times = self::EVENTS . '/' . $event['id'] . '/times';
        self::assertSame(2, $this->plan($event, $tomorrow, [
            'starts' => '10:00',
            'ends' => '12:00',
            'minutes' => 60,
            'places' => 3,
        ])['added']);
        self::assertSame(0, $this->json('PUT', self::EVENTS . '/' . $event['id'] . '/plan', $this->json('GET', self::EVENTS . '/' . $event['id'] . '/plan'))['added'], 'Those that are there stay.');
        $slots = $this->json('GET', $times)['times'];

        $this->form($event['id'], $event['id']);
        $this->register([['Jan', 'day'], ['Mia', 'day']], $event, $slots[0]['id']);

        self::assertSame([2, 0], array_column($this->json('GET', $times)['times'], 'taken'));
        self::assertSame('too_early', $this->letIn($event, $this->tickets()[0], 0)['admission']);
        $this->client->getCookieJar()->clear();
        $page = $this->client->request('GET', '/_hive/form/festival');
        self::assertNull($page->filter('option[value="' . $slots[0]['id'] . '"]')->attr('disabled'), 'One place is left.');

        try {
            $this->register([['Ann', 'day'], ['Bob', 'day']], $event, $slots[0]['id']);
            self::fail('Two do not fit any more.');
        } catch (\RuntimeException) {
        }
        self::assertCount(2, $this->tickets());
        $this->json('PUT', self::EVENTS . '/' . $event['id'] . '/plan', [
            'rules' => [],
        ]);
        self::assertSame([$slots[0]['id']], array_column($this->json('GET', $times)['times'], 'id'), 'Only the time nobody chose is gone.');
    }

    public function testAnExtraMayOpenNothingAndATicketMayNot(): void
    {
        $kind = static fn (string $name, bool $extra): array => [
            'id' => $name,
            'name' => $name,
            'price' => 4,
            'extra' => $extra,
            'access' => [],
        ];
        $adult = [
            'access' => [[
                'part' => 'hall',
                'times' => 1,
                'per' => 'total',
            ]],
        ] + $kind('Adult', false);
        $museum = static fn (array $kinds): array => [
            'title' => 'Museum',
            'parts' => [[
                'id' => 'hall',
                'name' => 'Hall',
            ]],
            'kinds' => $kinds,
        ];

        $event = $this->json('POST', self::EVENTS, $museum([$adult, $kind('Audio guide', true)]));
        self::assertSame([1, 0], array_map(static fn (array $one): int => \count($one['access']), $event['kinds']));

        $this->client->jsonRequest('POST', self::EVENTS, $museum([$adult, $kind('Student', false)]));
        self::assertResponseStatusCodeSame(422);
    }

    public function testTheTimesAreThoseOfTheDaySomebodyChose(): void
    {
        $event = $this->json('POST', self::EVENTS, [
            ...self::festivalData(),
            'parts' => [[
                'id' => 'fri',
                'name' => 'Gate',
                'atChosenTime' => true,
            ], [
                'id' => 'sat',
                'name' => 'Garden',
            ]],
        ]);
        $days = [new \DateTimeImmutable('+1 day')->format('Y-m-d'), new \DateTimeImmutable('+2 days')->format('Y-m-d')];
        $times = self::EVENTS . '/' . $event['id'] . '/times';
        self::assertSame(4, $this->plan($event, $days[0], [
            'starts' => '10:00',
            'ends' => '12:00',
            'minutes' => 60,
        ], $days[1])['added']);
        $form = new Form('museum');
        $form->rename('Museum');
        foreach ([
            'day' => 'ticket_days',
            'time' => 'ticket_times',
        ] as $name => $list) {
            $step = new Step($name);
            $form->formSteps()->add($step);
            $field = new Field($name);
            $field->rename($name);
            $field->relabel($name);
            $field->changeType('choice_with_price');
            $field->configure([
                'optionSource' => $list . ':' . $event['id'],
            ]);
            $step->addStepField(new StepField($step, $field));
        }
        $this->em->persist($form);
        $this->em->flush();
        $this->em->clear();

        $page = $this->client->request('GET', '/_hive/form/museum');
        self::assertSame(['', ...$days], $page->filter('select[name$="[day]"] option')->extract(['value']));
        $next = $page->filter('button[name$="[next]"]')->form();
        $page = $this->client->submit($next, [
            'hive_flow[day][day]' => $days[1],
        ]);
        $slots = $this->json('GET', $times . '?from=' . $days[1])['times'];
        self::assertSame(['', ...array_column($slots, 'id')], $page->filter('select[name$="[time]"] option')->extract(['value']));
    }

    public function testWhatSomebodyHasATicketForStays(): void
    {
        $event = $this->festival();
        $this->form($event['id']);
        $this->register([['Jan', 'friday']], $event);

        $this->client->jsonRequest('PUT', self::EVENTS . '/' . $event['id'], [
            ...$event,
            'kinds' => [$event['kinds'][1]],
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Friday', (string) $this->client->getResponse()->getContent());
        $this->client->jsonRequest('DELETE', self::EVENTS . '/' . $event['id']);
        self::assertResponseStatusCodeSame(422);

        $event['kinds'][0]['access'][] = [
            'part' => $event['parts'][1]['id'],
            'times' => 1,
            'per' => 'total',
        ];
        $this->json('PUT', self::EVENTS . '/' . $event['id'], $event);
        self::assertSame('welcome', $this->letIn($event, $this->tickets()[0], 1)['admission'], 'What a kind opens can change; the ticket stays the same.');
    }

    public function testAnEventHasToMakeSense(): void
    {
        foreach ([[
            'title' => '',
        ], [
            'parts' => [],
        ], [
            'kinds' => [],
        ]] as $wrong) {
            $this->client->jsonRequest('POST', self::EVENTS, [...self::festivalData(), ...$wrong]);
            self::assertResponseStatusCodeSame(422);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function festival(): array
    {
        return $this->json('POST', self::EVENTS, self::festivalData());
    }

    /**
     * @return array<string, mixed>
     */
    private static function festivalData(): array
    {
        $once = static fn (string $part): array => [
            'part' => $part,
            'times' => 1,
            'per' => 'total',
        ];

        return [
            'title' => 'Harbour Days',
            'parts' => [[
                'id' => 'fri',
                'name' => 'Friday',
            ], [
                'id' => 'sat',
                'name' => 'Saturday',
            ]],
            'kinds' => [[
                'id' => 'friday',
                'name' => 'Friday',
                'price' => 35,
                'places' => 3,
                'access' => [$once('fri')],
            ], [
                'id' => 'weekend',
                'name' => 'Weekend',
                'price' => 60,
                'access' => [$once('fri'), $once('sat')],
            ]],
        ];
    }

    /**
     * Everybody is a row with a kind; the time is asked once.
     */
    private function form(string $event, ?string $times = null): void
    {
        $form = new Form('festival');
        $form->rename('Passes');
        $step = new Step('step');
        $form->formSteps()->add($step);
        $fields = [['email', 'email', []], ['people', 'repeatable_group', [
            'rowFields' => [[
                'type' => 'text',
                'name' => 'name',
                'label' => 'Name',
            ], [
                'type' => 'choice_with_price',
                'name' => 'pass',
                'label' => 'Pass',
                'optionSource' => 'tickets:' . $event,
            ]],
        ]]];
        if ($times !== null) {
            $fields[] = ['time', 'choice_with_price', [
                'optionSource' => 'ticket_times:' . $times,
            ]];
        }
        foreach ($fields as [$name, $type, $config]) {
            $field = new Field($name);
            $field->rename($name);
            $field->relabel($name);
            $field->changeType($type);
            $field->configure($config);
            $step->addStepField(new StepField($step, $field));
        }
        $this->em->persist($form);
        $this->em->flush();
        $this->em->clear();
    }

    /**
     * @param list<array{string, string}> $people name and kind
     * @param array<string, mixed>        $event
     */
    private function register(array $people, array $event, ?string $time = null): void
    {
        new WebsiteFlowWalker($this->client)->complete('festival', $this->answers($people, $event, $time));
        $this->em->clear();
    }

    /**
     * @param list<array{string, string}> $people
     * @param array<string, mixed>        $event
     *
     * @return array<string, array<string, mixed>>
     */
    private function answers(array $people, array $event, ?string $time): array
    {
        $kinds = array_combine(array_map(static fn (array $kind): string => strtolower(explode(' ', (string) $kind['name'])[0]), $event['kinds']), array_column($event['kinds'], 'id'));

        return [
            'step' => [
                'email' => 'jan@example.test',
                'people' => array_map(static fn (array $person): array => [
                    'name' => $person[0],
                    'pass' => $kinds[$person[1]],
                ], $people),
                ...$time === null ? [] : [
                    'time' => $time,
                ],
            ],
        ];
    }

    /**
     * @return list<Ticket>
     */
    private function tickets(): array
    {
        /** @var list<Ticket> */
        return $this->em->createQuery('SELECT ticket FROM ' . Ticket::class . ' ticket ORDER BY ticket.changedAt, ticket.place')->getResult();
    }

    /**
     * @param array<string, mixed> $event
     *
     * @return array<string, mixed>
     */
    private function letIn(array $event, Ticket $ticket, int $part, bool $anyway = false): array
    {
        return $this->json('POST', $this->atTheDoorOf($event['id']) . '/entries', [
            'ticket' => $ticket->getCode(),
            'part' => $event['parts'][$part]['id'],
            'anyway' => $anyway,
        ]);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function json(string $method, string $url, array $body = []): array
    {
        $this->asThePhone();
        $this->client->jsonRequest($method, $url, $body);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $answer = json_decode((string) $this->client->getResponse()->getContent() ?: '[]', true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($answer) ? $answer : [];
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return TicketTestKernel::class;
    }
}
