<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Tests\Support\Ticket\FakeGates;
use Yiggle\Hive\Ticket\Domain\Model\DoorSale;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;
use Yiggle\Hive\Ticket\Domain\PaidWith;
use Yiggle\Hive\Ticket\Domain\Period;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;

/**
 * A gate of any make opens by itself, at the doors of the events where it works.
 */
final class AccessFunctionalTest extends TicketFunctionalTestCase
{
    public function testAGateOpensOnceForATicket(): void
    {
        $door = $this->door('Night Tide');
        $key = $this->machine($door);
        $code = $this->ticket($door)->getCode();

        self::assertSame([true, 'welcome'], $this->ask($key, $code . "\r\n"));
        self::assertSame([false, 'already_in'], $this->ask($key, $code));
        self::assertSame([false, 'unknown'], $this->ask($key, 'no ticket'));
        self::assertSame([false, 'unknown'], $this->ask($key, ''));
        self::assertSame('Turnstile', $this->em->getConnection()->fetchOne('SELECT let_in_by FROM hive_ticket_entries'));
    }

    public function testTheSameScanSentTwiceCountsOnce(): void
    {
        $door = $this->door('Night Tide');
        $key = $this->machine($door);
        $code = $this->ticket($door)->getCode();

        self::assertSame([true, 'welcome'], $this->ask($key, $code, id: 'scan-7'));
        self::assertSame([true, 'welcome'], $this->ask($key, $code, id: 'scan-7'), 'The line dropped, and the gate asked again.');
        self::assertSame([false, 'already_in'], $this->ask($key, $code, id: 'scan-8'));
    }

    public function testAPlainFormWithBasicAuthenticationWorksToo(): void
    {
        $door = $this->door('Night Tide');
        $key = $this->machine($door);
        $this->client->request('POST', '/_hive/access', [
            'code' => $this->ticket($door)->getCode(),
        ], server: [
            'PHP_AUTH_USER' => 'gate',
            'PHP_AUTH_PW' => $key,
        ]);

        self::assertSame('{"open":true,"reason":"welcome"}', $this->client->getResponse()->getContent());
    }

    public function testWithoutItsKeyNothingOpens(): void
    {
        $door = $this->door('Night Tide');
        $this->machine($door);
        $code = $this->ticket($door)->getCode();
        foreach (['', 'guessed'] as $key) {
            self::assertSame([false, 'unknown_key'], $this->ask($key, $code));
            self::assertResponseStatusCodeSame(401);
        }
    }

    public function testOneGateWorksAtTheDoorsOfSeveralEventsAndNoOther(): void
    {
        [$tide, $walk, $fair] = [$this->door('Night Tide'), $this->door('Evening Walk'), $this->door('Fair')];
        $key = $this->machine($tide);
        [$machine] = $this->view($tide)['machines'];
        $this->client->jsonRequest('PUT', $this->machinesOf($walk), [
            'machines' => [$machine['id']],
        ]);
        self::assertResponseStatusCodeSame(204);

        self::assertSame([true, 'welcome'], $this->ask($key, $this->ticket($tide)->getCode()));
        self::assertSame([true, 'welcome'], $this->ask($key, $this->ticket($walk)->getCode()));
        self::assertSame([false, 'unknown'], $this->ask($key, $this->ticket($fair)->getCode()));

        $this->client->jsonRequest('PUT', $this->machinesOf($walk), [
            'machines' => [],
        ]);
        self::assertSame([false, 'unknown'], $this->ask($key, $this->ticket($walk)->getCode()), 'Switched off there.');
        self::assertNotNull($this->view($tide)['machines'][0]['seenAt']);
    }

    public function testAGateStopsWithItsDoorAndWhenItIsRemoved(): void
    {
        $door = $this->door('Night Tide');
        $key = $this->machine($door);
        $code = $this->ticket($door)->getCode();
        $gate = $this->em->find(Gate::class, $door->getId()) ?? self::fail('It is not there.');
        $until = $gate->getUntil();
        $gate->change('Main', new \DateTimeImmutable('-1 minute'), null);
        $this->em->flush();
        self::assertSame([false, 'unknown'], $this->ask($key, $code));

        $gate = $this->em->find(Gate::class, $door->getId()) ?? self::fail('It is not there.');
        $gate->change('Main', $until, null);
        $this->em->flush();
        $this->client->jsonRequest('DELETE', '/admin/api/hive/ticket-machines/' . $this->view($door)['machines'][0]['id']);
        self::assertResponseStatusCodeSame(204);
        self::assertSame([false, 'unknown_key'], $this->ask($key, $code));
    }

    public function testADoorWhereSomebodyChoosesCannotOpenByItself(): void
    {
        $door = $this->door('Night Tide');
        $occasion = $this->em->find(Occasion::class, $door->getOccasion()->getId()) ?? self::fail('It is not there.');
        $key = $this->machine($door);
        $code = $this->ticket($door)->getCode();
        $occasion = $this->em->find(Occasion::class, $occasion->getId()) ?? self::fail('It is not there.');
        $occasion->addPart('Backstage');
        $this->em->flush();

        self::assertSame([false, 'not_set_up'], $this->ask($key, $code), 'A part came later.');
        self::assertFalse($this->view($door)['doors'][0]['opensAlone']);
        $this->client->jsonRequest('POST', $this->machinesOf($door), [
            'name' => 'Turnstile right',
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('Choose what this door checks first', (string) $this->client->getResponse()->getContent());
    }

    public function testAPhoneThatLetsSomebodyInOpensTheGate(): void
    {
        $gates = self::getContainer()->get(FakeGates::class);
        self::assertInstanceOf(FakeGates::class, $gates);
        $tide = $this->door('Night Tide')->getOccasion();
        $phone = $this->atTheDoorOf($tide->getId());
        $door = basename($phone);
        $admin = '/admin/api/hive/tickets/' . $tide->getId() . '/doors';
        $view = $this->json('PUT', $admin . '/' . $door, [
            'name' => 'Entrance',
            'until' => new \DateTimeImmutable('+1 day')->format('Y-m-d'),
            'opens' => 'fake:left',
        ]);
        self::assertSame([[
            'id' => 'fake:left',
            'name' => 'Left',
        ], [
            'id' => 'fake:broken',
            'name' => 'Broken',
        ]], $view['openers']);
        $this->client->jsonRequest('PUT', $admin . '/' . $door, [
            'name' => 'Entrance',
            'until' => new \DateTimeImmutable('+1 day')->format('Y-m-d'),
            'opens' => 'fake:gone',
        ]);
        self::assertResponseStatusCodeSame(422);

        $this->asThePhone();
        $ticket = $this->ticket($this->em->find(Gate::class, $door) ?? self::fail('It is not there.'));
        $shown = [
            'ticket' => $ticket->getCode(),
            'part' => $ticket->getOccasion()->getParts()[0]->getId(),
        ];
        self::assertTrue($this->json('POST', $phone . '/entries', $shown)['gate']);
        self::assertNull($this->json('POST', $phone . '/entries', $shown)['gate'], 'Already in, so it stays closed.');
        self::assertSame(['left'], $gates->opened);

        $late = $this->ticket($this->em->find(Gate::class, $door) ?? self::fail('It is not there.'));
        $answer = $this->json('POST', $phone . '/entries', [
            ...$shown,
            'ticket' => $late->getCode(),
            'at' => new \DateTimeImmutable('-5 minutes')->format(\DATE_ATOM),
        ]);
        self::assertSame(['welcome', null], [$answer['admission'], $answer['gate']], 'They walked through long ago.');

        $this->expectLoggedErrors('/fake:broken did not open: It is broken/');
        ($this->em->find(Gate::class, $door) ?? self::fail('It is not there.'))->openFor('fake:broken');
        $this->em->flush();
        $answer = $this->json('POST', $phone . '/entries', [
            ...$shown,
            'ticket' => $this->ticket($this->em->find(Gate::class, $door) ?? self::fail('It is not there.'))->getCode(),
        ]);
        self::assertSame(['welcome', false], [$answer['admission'], $answer['gate']]);
        self::assertSame(['left'], $gates->opened);
    }

    private function door(string $title): Gate
    {
        $occasion = new Occasion($title);
        $occasion->addKind('Floor')->giveAccess($occasion->addPart('Entrance'), 1, Period::Total);
        $gate = new Gate($occasion, 'Main', new \DateTimeImmutable('+1 day'));
        $this->em->persist($occasion);
        $this->em->persist($gate);
        $this->em->flush();

        return $gate;
    }

    private function machinesOf(Gate $door): string
    {
        return '/admin/api/hive/ticket-doors/' . $door->getId() . '/machines';
    }

    /**
     * @return string its key
     */
    private function machine(Gate $door): string
    {
        $made = $this->json('POST', $this->machinesOf($door), [
            'name' => ' Turnstile ',
        ]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM hive_ticket_machines WHERE key_hash = ?', [$made['key']]), 'Only a hash is kept.');

        return $made['key'];
    }

    /**
     * @return array<string, mixed>
     */
    private function view(Gate $door): array
    {
        return $this->json('GET', '/admin/api/hive/tickets/' . $door->getOccasion()->getId() . '/doors');
    }

    /**
     * @return array{bool, string}
     */
    private function ask(string $key, string $code, ?string $id = null): array
    {
        $this->client->jsonRequest('POST', '/_hive/access', [
            'code' => $code,
            'id' => $id,
        ], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $key,
        ]);
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);

        return [$answer['open'], $answer['reason']];
    }

    private function ticket(Gate $door): Ticket
    {
        $occasion = $this->em->find(Occasion::class, $door->getOccasion()->getId()) ?? self::fail('It is not there.');
        $sale = new DoorSale($occasion->getKinds()[0], 1, PaidWith::Cash, new \DateTimeImmutable(), null);
        $ticket = new PlannedTicket($occasion, [$occasion->getKinds()[0]])->soldAtTheDoor($sale, 1);
        $this->em->persist($sale);
        $this->em->persist($ticket);
        $this->em->flush();

        return $ticket;
    }
}
