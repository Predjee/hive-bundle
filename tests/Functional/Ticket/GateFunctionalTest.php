<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Period;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * A volunteer without an account scans with their own phone, at the door they were given and nowhere else.
 */
final class GateFunctionalTest extends TicketFunctionalTestCase
{
    private Occasion $tide;

    private string $admin = '';

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->tide = $this->occasion('Night Tide');
        $this->admin = '/admin/api/hive/tickets/' . $this->tide->getId() . '/doors';
    }

    public function testAnEditorMakesADoorAndAPhoneScansThere(): void
    {
        $view = $this->json('POST', $this->admin, $this->door());
        self::assertResponseStatusCodeSame(201);
        [$door] = $view['doors'];
        self::assertStringStartsWith('data:image/svg+xml;base64,', $door['picture']);
        [$page, $key] = explode('#', $door['link']);
        self::assertSame('http://localhost/_hive/en/door/' . $door['id'], $page);

        $this->client->request('GET', $page);
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('Night Tide', (string) $this->client->getResponse()->getContent(), 'A phone keeps the page, so it says nothing.');

        $this->connect($page, $key, ' Anna ');
        self::assertResponseStatusCodeSame(204);
        $cookie = $this->client->getResponse()->headers->getCookies()[0];
        self::assertSame([true, 'strict'], [$cookie->isHttpOnly(), $cookie->getSameSite()]);
        self::assertStringNotContainsString((string) $cookie->getValue(), implode('', array_map(strval(...), $this->em->getConnection()->fetchAllAssociative('SELECT token_hash FROM hive_ticket_gate_phones')[0])));

        $list = $this->json('GET', $page . '/list');
        self::assertSame(['Night Tide', ['Main', false]], [$list['title'], [$list['door']['name'], $list['door']['sells']]]);
        self::assertSame('welcome', $this->show($page, $this->ticket($this->tide))['admission']);
        self::assertSame('Anna', $this->em->getConnection()->fetchOne('SELECT let_in_by FROM hive_ticket_entries'));

        [$phone] = $this->json('GET', $this->admin)['doors'][0]['phones'];
        self::assertSame('Anna', $phone['name']);
        self::assertEqualsWithDelta(time(), strtotime((string) $phone['seenAt']), 10, 'In whatever time zone somebody reads it.');
    }

    public function testAPhoneWithoutTheLinkGetsNothing(): void
    {
        $door = $this->gate();
        $this->client->jsonRequest('GET', $door . '/list');
        self::assertResponseStatusCodeSame(401);
        self::assertSame('{"message":""}', $this->client->getResponse()->getContent());

        $this->connect($door, 'guessed');
        self::assertResponseStatusCodeSame(401);
        self::assertSame([], $this->client->getResponse()->headers->getCookies());
    }

    public function testALostPhoneIsDisconnected(): void
    {
        [$door, $gate] = [$this->atTheDoorOf($this->tide->getId()), $this->em->getRepository(Gate::class)->findAll()[0]];
        $this->json('GET', $door . '/list');
        $phone = $this->json('GET', $this->admin)['doors'][0]['phones'][0]['id'];

        self::assertSame([], $this->json('DELETE', $this->admin . '/' . $gate->getId() . '/phones/' . $phone)['doors'][0]['phones']);
        $this->client->jsonRequest('GET', $door . '/list');
        self::assertResponseStatusCodeSame(401);
    }

    public function testANewLinkStopsTheOldOneAndNotThePhones(): void
    {
        $door = $this->atTheDoorOf($this->tide->getId());
        $gate = $this->em->getRepository(Gate::class)->findAll()[0];
        $old = $this->keyOf($gate);

        $link = $this->json('POST', $this->admin . '/' . $gate->getId() . '/link')['doors'][0]['link'];
        $this->json('GET', $door . '/list');
        $this->connect($door, $old);
        self::assertResponseStatusCodeSame(401);
        $this->connect($door, explode('#', (string) $link)[1]);
        self::assertResponseStatusCodeSame(204);
    }

    public function testADoorStopsAfterItsLastDay(): void
    {
        $door = $this->atTheDoorOf($this->tide->getId());
        $gate = $this->em->getRepository(Gate::class)->findAll()[0];
        $gate->change('Main', new \DateTimeImmutable('-1 minute'), null);
        $this->em->flush();

        $this->client->jsonRequest('GET', $door . '/list');
        self::assertResponseStatusCodeSame(401);
        $this->connect($door, $this->keyOf($gate));
        self::assertResponseStatusCodeSame(401);
        self::assertTrue($this->json('GET', $this->admin)['doors'][0]['over']);
    }

    public function testAPhoneOnlyScansItsOwnEvent(): void
    {
        $door = $this->atTheDoorOf($this->tide->getId());
        $walk = $this->occasion('Evening Walk');
        $other = $this->ticket($walk);
        $sale = $other->getSale()?->getId();

        self::assertSame('unknown', $this->show($door, $other)['admission']);
        foreach ([['DELETE', '/' . $other->getId() . '/entry/' . $this->tide->getParts()[0]->getId()], ['PUT', '/' . $other->getId() . '/block'], ['GET', '/' . $other->getId() . '/time'], ['PUT', '/' . $other->getId() . '/time'], ['DELETE', '/sales/' . $sale]] as [$method, $path]) {
            $this->client->jsonRequest($method, $door . $path);
            self::assertResponseStatusCodeSame(404, $method . ' ' . $path);
        }
    }

    public function testAPhoneDoesWhatItsDoorMay(): void
    {
        $gate = new Gate($this->tide, 'Main', new \DateTimeImmutable('+1 day'));
        $backstage = $this->tide->addPart('Backstage');
        $gate->change('Main', $gate->getUntil(), $backstage);
        $this->em->persist($gate);
        $this->em->flush();
        $door = '/_hive/en/door/' . $gate->getId();
        $this->connect($door, $this->keyOf($gate));

        self::assertSame(['Backstage'], array_column($this->json('GET', $door . '/list')['parts'], 'name'));
        $ticket = $this->ticket($this->tide);
        $this->client->jsonRequest('POST', $door . '/entries', [
            'ticket' => $ticket->getCode(),
            'part' => $this->tide->getParts()[0]->getId(),
        ]);
        self::assertResponseStatusCodeSame(404, 'Not at the entrance.');
        foreach ([['GET', '/sales'], ['POST', '/sales'], ['PUT', '/' . $ticket->getId() . '/block']] as [$method, $path]) {
            $this->client->jsonRequest($method, $door . $path);
            self::assertResponseStatusCodeSame(403, $method . ' ' . $path);
        }
    }

    public function testAnotherSiteCannotAskAsAPhone(): void
    {
        $door = $this->atTheDoorOf($this->tide->getId());
        $this->client->jsonRequest('POST', $door . '/entries', [], [
            'HTTP_SEC_FETCH_SITE' => 'cross-site',
        ]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testADoorNeedsANameAndALastDay(): void
    {
        foreach ([['name', ' ', 'Give the door a name'], ['until', '2027-02-31', 'Choose the last day']] as [$field, $value, $message]) {
            $this->client->jsonRequest('POST', $this->admin, [
                ...$this->door(),
                $field => $value,
            ]);
            self::assertResponseStatusCodeSame(422);
            self::assertStringContainsString($message, (string) $this->client->getResponse()->getContent());
        }
    }

    public function testAPhoneKeepsTheApp(): void
    {
        $this->client->request('GET', '/_hive/door-app/worker.js');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Service-Worker-Allowed', '/');
        self::assertSame(1, preg_match('/^const APP = (.*);$/m', (string) $this->client->getResponse()->getContent(), $found));
        $app = json_decode($found[1], true, 512, \JSON_THROW_ON_ERROR);
        self::assertContains('/_hive/door-app/' . $app['version'] . '/vendor/preact.js', $app['files']);
        foreach ($app['files'] as $file) {
            $this->client->request('GET', $file);
            self::assertResponseIsSuccessful($file);
            preg_match_all("/(?:from |^import )'\\.\\/([^']+)'/m", (string) $this->client->getResponse()->getContent(), $imports);
            foreach ($imports[1] as $import) {
                self::assertContains('/_hive/door-app/' . $app['version'] . '/' . $import, $app['files'], $file . ' needs it.');
            }
        }
        $this->expectLoggedErrors('/NotFound/');
        $this->client->request('GET', '/_hive/door-app/' . str_repeat('0', 16) . '/app.js');
        self::assertResponseStatusCodeSame(404, 'Of another version.');
    }

    /**
     * @return array<string, mixed>
     */
    private function door(): array
    {
        return [
            'name' => 'Main',
            'part' => null,
            'until' => new \DateTimeImmutable('+1 day')->format('Y-m-d'),
            'sells' => false,
            'blocks' => false,
        ];
    }

    private function gate(): string
    {
        $gate = new Gate($this->tide, 'Main', new \DateTimeImmutable('+1 day'));
        $this->em->persist($gate);
        $this->em->flush();

        return '/_hive/en/door/' . $gate->getId();
    }

    private function occasion(string $title): Occasion
    {
        $occasion = new Occasion($title);
        $occasion->addKind('Floor')->giveAccess($occasion->addPart('Entrance'), 1, Period::Total);
        $this->em->persist($occasion);
        $this->em->flush();

        return $occasion;
    }

    private function ticket(Occasion $occasion): Ticket
    {
        $occasion = $this->em->find(Occasion::class, $occasion->getId()) ?? self::fail('It is not there.');
        $sale = new DoorSale($occasion->getKinds()[0], 1, PaidWith::Cash, new \DateTimeImmutable(), null);
        $ticket = new PlannedTicket($occasion, [$occasion->getKinds()[0]])->soldAtTheDoor($sale, 1);
        $this->em->persist($sale);
        $this->em->persist($ticket);
        $this->em->flush();

        return $ticket;
    }

    private function connect(string $door, string $key, string $name = 'Bo'): void
    {
        $this->client->jsonRequest('POST', $door . '/phone', [
            'key' => $key,
            'name' => $name,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function show(string $door, Ticket $ticket): array
    {
        return $this->json('POST', $door . '/entries', [
            'ticket' => $ticket->getCode(),
            'part' => $this->tide->getParts()[0]->getId(),
        ]);
    }
}
