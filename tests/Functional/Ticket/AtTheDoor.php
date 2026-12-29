<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\BrowserKit\Cookie;
use Yiggle\Hive\Ticket\Application\Gate\GateLinkInterface;
use Yiggle\Hive\Ticket\Domain\Model\Gate;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;

/**
 * The browser of the test is a phone at a door that may do everything.
 */
trait AtTheDoor
{
    /**
     * @var list<Cookie>
     */
    private array $phones = [];

    /**
     * @return string where the phone asks and tells
     */
    protected function atTheDoorOf(string $occasionId): string
    {
        $occasion = $this->em->find(Occasion::class, $occasionId);
        self::assertInstanceOf(Occasion::class, $occasion);
        $gate = new Gate($occasion, 'Entrance', new \DateTimeImmutable('+1 year'));
        $gate->allow(true, true);
        $this->em->persist($gate);
        $this->em->flush();
        $door = '/_hive/en/door/' . $gate->getId();
        $this->client->jsonRequest('POST', $door . '/phone', [
            'key' => $this->keyOf($gate),
            'name' => 'Anna',
        ]);
        self::assertResponseStatusCodeSame(204);
        array_push($this->phones, ...$this->client->getCookieJar()->all());

        return $door;
    }

    /**
     * Whoever registers in between is somebody else, with a browser of their own.
     */
    protected function asThePhone(): void
    {
        array_map($this->client->getCookieJar()->set(...), $this->phones);
    }

    protected function keyOf(Gate $gate): string
    {
        $link = self::getContainer()->get(GateLinkInterface::class);
        self::assertInstanceOf(GateLinkInterface::class, $link);

        return (string) parse_url($link->of($gate, 'https://example.com', 'en'), \PHP_URL_FRAGMENT);
    }
}
