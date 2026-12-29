<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\Mime\Email;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ticket\Application\TicketMaker;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\TicketState;

/**
 * Everybody with a ticket hears it, and gets their money when it is called off.
 */
final class TicketNewsFunctionalTest extends TicketFunctionalTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $event;

    /**
     * @var list<string>
     */
    private array $times;

    private string $jan;

    private string $mia;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Others than in a test before: how often one address is mailed is limited, and that outlives a test.
        [$this->jan, $this->mia] = array_map(static fn (string $name): string => \sprintf('%s-%s@example.test', $name, bin2hex(random_bytes(4))), ['jan', 'mia']);
        $this->event = $this->event([[
            'id' => 'gate',
            'name' => 'Gate',
            'atChosenTime' => true,
        ]], [[
            'name' => 'Adult',
            'price' => 30,
            'opens' => ['gate'],
        ], [
            'name' => 'Child',
            'price' => 12.5,
            'opens' => ['gate'],
        ]]);
        $times = self::EVENTS . '/' . $this->event['id'] . '/times';
        $this->json('POST', $times, [
            'from' => new \DateTimeImmutable('+1 day')->format('Y-m-d'),
            'starts' => '10:00',
            'ends' => '12:00',
            'minutes' => 60,
        ]);
        $this->times = array_column($this->json('GET', $times)['times'], 'id');
        $this->form([
            'step' => [
                'email' => ['email', []],
                'time' => self::choiceOf('ticket_times:' . $this->event['id']),
                'one' => self::choiceOf('tickets:' . $this->event['id']),
                'shirt' => ['quantity_with_price', [
                    'price' => 20,
                ]],
            ],
        ]);
        $this->takePayments();
        $this->buy($this->jan, 0, 'Adult', 1);
        $this->buy($this->mia, 1, 'Child', 0);
    }

    public function testEverybodyHearsItOnce(): void
    {
        $this->json('POST', '/admin/api/hive/tickets/' . $this->event['id'] . '/sales', [
            'kind' => $this->event['kinds'][0]['id'],
            'time' => $this->times[0],
        ]);
        self::assertSame([
            'registrations' => 2,
            'tickets' => 3,
            'unknown' => 1,
            'worthMinor' => 4250,
        ], $this->json('GET', $this->news('/reach')));
        self::assertSame(1, $this->json('GET', $this->news('/reach?time=' . $this->times[1]))['registrations']);
        self::assertSame(1, $this->json('GET', $this->news('/reach?kind=' . $this->event['kinds'][1]['id']))['registrations']);

        $mails = $this->mailsOf(fn (): array => $this->tell([]));
        self::assertSame([$this->jan, $this->mia], array_keys($mails));
        self::assertStringContainsString('Bring a coat', (string) $mails[$this->jan]->getHtmlBody());
        self::assertStringContainsString('/tickets/', (string) $mails[$this->jan]->getTextBody());
        [$news] = $this->json('GET', $this->news())['news'];
        self::assertSame([2, 0, 0, null], [$news['told']['told'], $news['told']['waiting'], $news['money']['done']['registrations'], $news['for']]);
        self::assertSame([], $this->mailsOf(fn (): array => $this->json('POST', $this->news('/' . $news['id'] . '/again'))), 'Nobody hears it twice.');

        self::assertSame([$this->mia], array_keys($this->mailsOf(fn (): array => $this->tell([
            'time' => $this->times[1],
        ]))));
    }

    public function testATimeThatIsCalledOffGivesTheMoneyBack(): void
    {
        $mails = $this->mailsOf(fn (): array => $this->tell([
            'time' => $this->times[0],
            'callsOff' => true,
            'givesBack' => true,
        ]));

        self::assertSame([$this->jan], array_keys($mails));
        self::assertStringContainsString('€30.00', (string) $mails[$this->jan]->getTextBody(), 'The ticket, and not the shirt.');
        self::assertStringNotContainsString('/tickets/', (string) $mails[$this->jan]->getTextBody());
        self::assertSame([
            'registrations' => 1,
            'minor' => 3000,
        ], $this->json('GET', $this->news())['news'][0]['money']['done']);
        self::assertSame([OrderState::PartiallyRefunded, OrderState::Paid], array_map(static fn (Order $order): OrderState => $order->getState(), $this->em->getRepository(Order::class)->findBy([], [
            'id' => 'ASC',
        ])));
        self::assertSame([TicketState::Cancelled, TicketState::Valid], $this->states());
        self::assertSame('cancelled', $this->json('POST', '/admin/api/hive/tickets/' . $this->event['id'] . '/entries', [
            'ticket' => $this->tickets()[0]->getCode(),
            'part' => $this->event['parts'][0]['id'],
        ])['admission']);

        $maker = self::getContainer()->get(TicketMaker::class);
        self::assertInstanceOf(TicketMaker::class, $maker);
        $maker->bringUpToDate($this->tickets()[0]->getSubmission() ?? self::fail());
        self::assertSame(TicketState::Cancelled, $this->states()[0], 'A corrected name does not bring it back.');
        $this->client->getCookieJar()->clear();
        $options = $this->client->request('GET', '/_hive/form/park')->filter('select[name$="[time]"] option')->extract(['value']);
        self::assertSame(['', $this->times[1]], $options);
        $this->client->jsonRequest('POST', $this->news(), [
            'subject' => 'Again',
            'text' => 'Again',
            'time' => $this->times[0],
            'callsOff' => true,
        ]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testAnEventThatIsCalledOffIsNotSoldAnyMore(): void
    {
        $mails = $this->mailsOf(fn (): array => $this->tell([
            'callsOff' => true,
        ]));

        self::assertCount(2, $mails);
        self::assertStringNotContainsString('€', (string) $mails[$this->jan]->getTextBody());
        self::assertSame([TicketState::Cancelled, TicketState::Cancelled], $this->states());
        self::assertTrue($this->json('GET', self::EVENTS . '/' . $this->event['id'])['calledOff']);
        self::assertSame([], $this->json('GET', '/admin/api/hive/tickets/' . $this->event['id'] . '/sales')['kinds']);
        $this->client->getCookieJar()->clear();
        self::assertCount(0, $this->client->request('GET', '/_hive/form/park')->filter('option[value="' . $this->event['kinds'][0]['id'] . '"]'));
    }

    public function testTheOverviewCountsWhatWasSoldAndNotWhatWasCalledOff(): void
    {
        $this->json('POST', '/admin/api/hive/tickets/' . $this->event['id'] . '/sales', [
            'kind' => $this->event['kinds'][0]['id'],
            'time' => $this->times[1],
        ]);
        $sales = $this->json('GET', self::EVENTS . '/' . $this->event['id'] . '/sales');
        self::assertSame([3, 7250], [$sales['tickets'], $sales['worthMinor']]);
        self::assertSame([[2, 1]], array_map(static fn (array $day): array => [$day['site'], $day['door']], $sales['days']));
        self::assertSame([2, 1], array_column($sales['kinds'], 'tickets'));

        $this->tell([
            'time' => $this->times[0],
            'callsOff' => true,
        ]);
        self::assertSame([1, 1], array_column($this->json('GET', self::EVENTS . '/' . $this->event['id'] . '/sales')['kinds'], 'tickets'));
    }

    public function testNewsHasToSaySomething(): void
    {
        foreach ([[
            'subject' => '',
        ], [
            'kind' => $this->event['kinds'][0]['id'],
            'callsOff' => true,
        ]] as $wrong) {
            $this->client->jsonRequest('POST', $this->news(), [
                'subject' => 'News',
                'text' => 'News',
                ...$wrong,
            ]);
            self::assertResponseStatusCodeSame(422);
        }
    }

    private function buy(string $email, int $time, string $kind, int $shirts): void
    {
        $this->pay($this->register([
            'step' => [
                'email' => $email,
                'time' => $this->times[$time],
                'one' => self::kindOf($this->event, $kind),
                'shirt' => $shirts,
            ],
        ]));
    }

    private function news(string $path = ''): string
    {
        return self::EVENTS . '/' . $this->event['id'] . '/news' . $path;
    }

    /**
     * @param array<string, mixed> $news
     *
     * @return array<string, mixed>
     */
    private function tell(array $news): array
    {
        return $this->json('POST', $this->news(), [
            'subject' => 'About tomorrow',
            'text' => 'Bring a coat.',
            ...$news,
        ]);
    }

    /**
     * @param \Closure(): mixed $do
     *
     * @return array<string, Email> by address
     */
    private function mailsOf(\Closure $do): array
    {
        $before = \count(self::getMailerMessages());
        $do();
        $mails = [];
        foreach (\array_slice(self::getMailerMessages(), $before) as $mail) {
            self::assertInstanceOf(Email::class, $mail);
            $mails[$mail->getTo()[0]->getAddress()] = $mail;
        }
        ksort($mails);

        return $mails;
    }

    /**
     * @return list<TicketState>
     */
    private function states(): array
    {
        return array_map(static fn (Ticket $ticket): TicketState => $ticket->getState(), $this->tickets());
    }
}
