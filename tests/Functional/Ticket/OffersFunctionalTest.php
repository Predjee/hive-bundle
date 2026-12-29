<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\DomCrawler\Crawler;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * Tickets as what is for sale: how many of each, and the days in a calendar.
 */
final class OffersFunctionalTest extends TicketFunctionalTestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $event;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->event = $this->event([[
            'id' => 'park',
            'name' => 'Park',
            'atChosenTime' => true,
        ], [
            'id' => 'karts',
            'name' => 'Karts',
        ]], [[
            'name' => 'Adult',
            'description' => 'From 13 years',
            'price' => 30,
            'places' => 3,
            'opens' => ['park'],
        ], [
            'name' => 'Child',
            'price' => 25,
            'opens' => ['park'],
        ], [
            'name' => 'Ride',
            'price' => 10,
            'extra' => true,
            'needsTicket' => true,
            'opens' => ['karts'],
        ]]);
        $this->plan($this->event, $this->day(1), [
            'starts' => '10:00',
            'ends' => '18:00',
        ], $this->day(40));
        $this->plan($this->event, $this->day(2), [
            'starts' => '10:00',
            'ends' => '18:00',
            'surcharge' => 7.5,
        ]);
        $this->form([
            'when' => [
                'day' => ['choice_with_price', [
                    'presentation' => 'calendar',
                    'optionSource' => 'ticket_days:' . $this->event['id'],
                ]],
            ],
            'who' => [
                'people' => ['repeatable_group', [
                    'presentation' => 'counts',
                    'minRows' => 1,
                    'rowFields' => [[
                        'type' => 'choice_with_price',
                        'name' => 'ticket',
                        'label' => 'Ticket',
                        'multiple' => true,
                        'optionSource' => 'tickets:' . $this->event['id'],
                    ]],
                ]],
                'email' => ['email', []],
            ],
        ]);
    }

    public function testACalendarSaysWhatADayCosts(): void
    {
        $page = $this->client->request('GET', '/_hive/form/park');
        $day = $page->filter('input[value="' . $this->day(2) . '"]')->closest('label');
        self::assertInstanceOf(Crawler::class, $day);
        self::assertStringContainsString('is-dearer', (string) $day->attr('class'));
        self::assertSame('€32.50', $day->filter('.hive-calendar__note')->text());
        self::assertSame('€25', $page->filter('input[value="' . $this->day(1) . '"]')->closest('label')?->filter('.hive-calendar__note')->text());
        self::assertGreaterThan(1, $page->filter('.hive-calendar__month')->count(), 'Every month is there without a script.');
        self::assertCount(40, $page->filter('.hive-calendar input:not([value=""])'));
    }

    public function testNumbersBecomeATicketEach(): void
    {
        $page = $this->next($this->day(2));
        self::assertSame(['Adult From 13 years Only 3 left', 'Child Park', 'Ride Karts'], $page->filter('.hive-offer__words')->each(static fn (Crawler $words): string => $words->text()));
        $form = $page->filter('button[name$="[finish]"]')->form();
        $this->client->submit($form, [
            'hive_flow[who][people][counts][' . $this->kind('Adult') . ']' => '1',
            'hive_flow[who][people][counts][' . $this->kind('Child') . ']' => '2',
            'hive_flow[who][people][counts][' . $this->kind('Ride') . ']' => '2',
            'hive_flow[who][email]' => 'jan@example.test',
        ]);
        self::assertResponseRedirects();
        $this->em->clear();

        self::assertSame([['Adult', 'Ride'], ['Child', 'Ride'], ['Child']], array_map(static fn (Ticket $ticket): array => array_map(static fn (Kind $kind): string => $kind->getName(), $ticket->getKinds()), $this->tickets()), 'A ride comes with a ticket.');
        self::assertSame([1, 2, 2], array_column($this->json('GET', self::EVENTS . '/' . $this->event['id'])['kinds'], 'taken'));
    }

    public function testNothingChosenIsAnAnswerThatIsAskedAgain(): void
    {
        $page = $this->client->submit($this->next($this->day(1))->filter('button[name$="[finish]"]')->form(), [
            'hive_flow[who][email]' => 'jan@example.test',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertNotSame('', $page->filter('.hive-fieldset .hive-errors')->text());

        $page = $this->client->submit($page->filter('button[name$="[finish]"]')->form(), [
            'hive_flow[who][people][counts][' . $this->kind('Adult') . ']' => '4',
            'hive_flow[who][email]' => 'jan@example.test',
        ]);
        self::assertSame('4', $page->filter('input[name$="[counts][' . $this->kind('Adult') . ']"]')->attr('value'), 'Too many, and still there to change.');
        self::assertSame([], $this->tickets());
    }

    private function next(string $day): Crawler
    {
        return $this->client->submit($this->client->request('GET', '/_hive/form/park')->filter('button[name$="[next]"]')->form(), [
            'hive_flow[when][day]' => $day,
        ]);
    }

    private function kind(string $name): string
    {
        return self::kindOf($this->event, $name);
    }

    private function day(int $ahead): string
    {
        return new \DateTimeImmutable('+' . $ahead . ' days')->format('Y-m-d');
    }
}
