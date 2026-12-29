<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\Mime\Email;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundFailedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Tests\Support\Submission\WebsiteFlowWalker;
use Yiggle\Hive\Ticket\Domain\Model\FormTickets;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\NewsReceiver;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\MoneyBack;

/**
 * Money and tickets say the same, in whatever order things happen.
 */
final class TicketMoneyFunctionalTest extends TicketFunctionalTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $event;

    /**
     * @var list<string>
     */
    private array $times;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->event = $this->event([[
            'id' => 'gate',
            'name' => 'Gate',
            'atChosenTime' => true,
        ]], [[
            'name' => 'Adult',
            'price' => 30,
            'places' => 10,
            'opens' => ['gate'],
        ], [
            'name' => 'Child',
            'price' => 12.5,
            'places' => 10,
            'opens' => ['gate'],
        ]]);
        $times = self::EVENTS . '/' . $this->event['id'] . '/times';
        $this->plan($this->event, new \DateTimeImmutable('+3 days')->format('Y-m-d'), [
            'starts' => '10:00',
            'ends' => '12:00',
            'minutes' => 60,
            'places' => 5,
            'surcharge' => 5,
        ]);
        $this->times = array_column($this->json('GET', $times)['times'], 'id');
        $this->form([
            'step' => [
                'email' => ['email', []],
                'people' => ['repeatable_group', [
                    'rowFields' => [[
                        'type' => 'text',
                        'name' => 'name',
                        'label' => 'Name',
                    ], [
                        'type' => 'choice_with_price',
                        'name' => 'time',
                        'label' => 'Time',
                        'optionSource' => 'ticket_times:' . $this->event['id'],
                    ], [
                        'type' => 'choice_with_price',
                        'name' => 'ticket',
                        'label' => 'Ticket',
                        'optionSource' => 'tickets:' . $this->event['id'],
                    ]],
                ]],
            ],
        ]);
        $this->takePayments();
    }

    public function testATicketThatIsRefundedOpensNothingAndItsPlaceIsFree(): void
    {
        $this->pay($this->order([
            'Jan' => 'Adult',
            'Mia' => 'Child',
        ]));
        self::assertSame([1, 1, 2, 0], $this->taken());

        $lines = $this->json('GET', $this->refund())['lines'];
        $child = array_find($lines, static fn (array $line): bool => str_contains((string) $line['label'], 'Child')) ?? self::fail((string) json_encode($lines));
        $this->json('POST', $this->refund(), [
            'quantities' => [
                $child['key'] => 1,
            ],
            'idempotencyKey' => 'child',
            'releasePlaces' => true,
        ]);

        self::assertSame(['valid', 'blocked'], $this->states());
        self::assertSame([1, 0, 1, 0], $this->taken());
        self::assertSame([
            'registrations' => 1,
            'minor' => 4000,
        ], $this->callOff()['money']['done'], 'What was refunded before does not go back again, and what her time cost does.');
    }

    public function testOneOfThreeEqualTicketsIsTheOneOfThatPerson(): void
    {
        $this->pay($this->order([
            'Jan' => 'Adult',
            'Mia' => 'Adult',
            'Lea' => 'Adult',
        ]));
        $mia = array_find($this->json('GET', $this->refund())['lines'], static fn (array $line): bool => str_contains((string) $line['label'], '# 2') && str_contains((string) $line['label'], 'Adult')) ?? self::fail('Her line is not there.');
        $this->json('POST', $this->refund(), [
            'quantities' => [
                $mia['key'] => 1,
            ],
            'idempotencyKey' => 'mia',
        ]);

        self::assertSame(['valid', 'blocked', 'valid'], $this->states());
        self::assertSame([3, 0, 3, 0], $this->taken(), 'Her place stays hers until somebody gives it away.');
    }

    public function testWhoPaysAfterItWasCalledOffHearsItAndGetsTheMoneyBack(): void
    {
        $pay = $this->order([
            'Jan' => 'Adult',
        ]);
        self::assertSame(0, $this->callOff()['told']['told']);
        $before = \count($this->mails);

        $this->pay($pay);

        self::assertSame(['cancelled'], $this->states());
        [$news] = $this->json('GET', $this->news())['news'];
        self::assertSame([1, 1, 3500], [$news['told']['told'], $news['money']['done']['registrations'], $news['money']['done']['minor']]);
        self::assertNotEmpty(array_filter(\array_slice($this->mails, $before), static fn (Email $mail): bool => $mail->getSubject() === 'Off'));
    }

    public function testATransferThatArrivesAfterItWasCalledOffGoesBackByHand(): void
    {
        $settings = $this->em->getRepository(FormPaymentSettings::class)->findAll()[0];
        $settings->change(new PaymentSettings());
        $this->em->flush();
        $this->em->clear();
        $this->order([
            'Jan' => 'Adult',
        ]);
        self::assertSame(['valid'], $this->states());
        self::assertSame(1, $this->callOff()['money']['nothing']['registrations']);

        $submission = $this->tickets()[0]->getSubmission()?->getUuid();
        $this->json('POST', '/admin/api/hive/submissions/' . $submission . '/offline-payment', [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        self::assertSame([
            'registrations' => 1,
            'minor' => 3500,
        ], $this->json('GET', $this->news())['news'][0]['money']['by_hand']);
    }

    public function testWhoMovedGetsBackWhatTheFirstTimeCost(): void
    {
        $this->pay($this->order([
            'Jan' => 'Adult',
        ]));
        $this->json('PUT', $this->atTheDoorOf($this->event['id']) . '/' . $this->tickets()[0]->getId() . '/time', [
            'time' => $this->times[1],
        ]);

        self::assertSame(3500, $this->callOff([
            'time' => $this->times[1],
        ])['money']['done']['minor']);
    }

    public function testWhatThePaymentProviderSaysInTheEndCounts(): void
    {
        $this->pay($this->order([
            'Jan' => 'Adult',
        ]));
        $this->callOff();
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);

        foreach ([[OrderRefundFailedEvent::class, MoneyBack::Failed], [OrderRefundedEvent::class, MoneyBack::Done]] as [$event, $money]) {
            $this->em->clear();
            $this->em->getRepository(NewsReceiver::class)->findAll()[0]->giveBack(MoneyBack::OnItsWay, 3500);
            $this->em->flush();
            $refund = $this->em->getRepository(Refund::class)->findAll()[0];
            $events->dispatch($event === OrderRefundedEvent::class ? new OrderRefundedEvent($refund->getOrder(), 'refund', $refund) : new OrderRefundFailedEvent($refund->getOrder(), $refund));

            self::assertSame($money, $this->em->getRepository(NewsReceiver::class)->findAll()[0]->getMoney());
        }
    }

    public function testAFormThatGivesEverybodyATicketStopsWithTheEvent(): void
    {
        $this->form([
            'who' => [
                'mail' => ['email', []],
            ],
        ], 'walk');
        $form = $this->em->find(Form::class, 'walk') ?? self::fail('There is no form.');
        $kind = $this->em->find(Kind::class, $this->event['kinds'][0]['id']) ?? self::fail('There is no ticket.');
        $settings = new FormTickets($form, $kind->getOccasion());
        $settings->give($kind->getOccasion(), $kind);
        $this->em->persist($settings);
        $this->em->flush();
        $this->em->clear();
        $this->callOff();

        try {
            new WebsiteFlowWalker($this->client)->complete('walk', [
                'who' => [
                    'mail' => 'jan@example.test',
                ],
            ]);
            self::fail('There is nothing to register for.');
        } catch (\RuntimeException $refused) {
            self::assertStringContainsString('Park does not go on, so you cannot register any more.', $refused->getMessage());
        }
        self::assertSame([], $this->tickets());
    }

    public function testWhatSomebodyIsPayingForCannotBeTakenAway(): void
    {
        $this->order([
            'Jan' => 'Child',
        ]);
        $event = $this->json('GET', self::EVENTS . '/' . $this->event['id']);
        self::assertSame([false, true], array_column($event['kinds'], 'inUse'));

        $plan = $this->json('PUT', self::EVENTS . '/' . $this->event['id'] . '/plan', [
            'rules' => [],
        ]);
        self::assertSame([1], array_column($plan['outside'], 'taken'), 'The time nobody chose is gone, the other one stays.');
        $this->client->jsonRequest('PUT', self::EVENTS . '/' . $this->event['id'], [
            ...$event,
            'kinds' => [$event['kinds'][0]],
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testADayIsADayWhenTheClockChanges(): void
    {
        $before = \count($this->json('GET', self::EVENTS . '/' . $this->event['id'] . '/times')['times']);
        self::assertSame(3, $this->plan($this->event, '2027-03-27', [
            'starts' => '00:00',
            'ends' => '23:59',
        ], '2027-03-29')['added']);
        self::assertCount($before + 3, $this->json('GET', self::EVENTS . '/' . $this->event['id'] . '/times')['times']);
    }

    /**
     * @param array<string, string> $people kinds by name
     *
     * @return string where they pay
     */
    private function order(array $people): string
    {
        return $this->register([
            'step' => [
                'email' => bin2hex(random_bytes(4)) . '@example.test',
                'people' => array_map(fn (string $name, string $kind): array => [
                    'name' => $name,
                    'time' => $this->times[0],
                    'ticket' => self::kindOf($this->event, $kind),
                ], array_keys($people), array_values($people)),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $news
     *
     * @return array<string, mixed> the news as the list shows it
     */
    private function callOff(array $news = []): array
    {
        $this->json('POST', $this->news(), [
            'subject' => 'Off',
            'text' => 'It does not go on.',
            'callsOff' => true,
            'givesBack' => true,
            ...$news,
        ]);

        return $this->json('GET', $this->news())['news'][0];
    }

    private function news(): string
    {
        return self::EVENTS . '/' . $this->event['id'] . '/news';
    }

    private function refund(): string
    {
        return '/admin/api/hive/submissions/' . $this->tickets()[0]->getSubmission()?->getUuid() . '/refund';
    }

    /**
     * @return list<string>
     */
    private function states(): array
    {
        return array_map(static fn (Ticket $ticket): string => $ticket->getState()->value, $this->tickets());
    }

    /**
     * @return list<int> of both kinds and both times
     */
    private function taken(): array
    {
        return [
            ...array_column($this->json('GET', self::EVENTS . '/' . $this->event['id'])['kinds'], 'taken'),
            ...array_column($this->json('GET', self::EVENTS . '/' . $this->event['id'] . '/times')['times'], 'taken'),
        ];
    }
}
