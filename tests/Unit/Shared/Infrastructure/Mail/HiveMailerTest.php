<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Infrastructure\Mail;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Yiggle\Hive\Shared\Application\Mail\MailVolumeInterface;
use Yiggle\Hive\Shared\Infrastructure\Mail\HiveMailer;

final class HiveMailerTest extends TestCase
{
    /**
     * @var list<int>
     */
    private array $recorded = [];

    /**
     * @var list<RawMessage>
     */
    private array $sent = [];

    public function testEveryAddressCountsAsOneRecipient(): void
    {
        $this->mailer()->send($this->email()->cc('b@example.com')->bcc('c@example.com', 'd@example.com'));

        self::assertSame([4], $this->recorded);
    }

    public function testAnEnvelopeDecidesTheRecipients(): void
    {
        $this->mailer()->send($this->email(), new Envelope(new Address('from@example.com'), [new Address('x@example.com'), new Address('y@example.com')]));

        self::assertSame([2], $this->recorded);
    }

    public function testAMailTheMailerRefusesIsNotCounted(): void
    {
        $failing = new HiveMailer(new class() implements MailerInterface {
            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                throw new \RuntimeException('Refused.');
            }
        }, $this->volume());

        try {
            $failing->send($this->email());
        } catch (\RuntimeException) {
        }

        self::assertSame([], $this->recorded);
    }

    public function testWithATransportEveryMailNamesIt(): void
    {
        $this->mailer('hive')->send($this->email());

        $sent = $this->sent[0];
        self::assertInstanceOf(Email::class, $sent);
        self::assertSame('hive', $sent->getHeaders()->get('X-Transport')?->getBodyAsString());
    }

    public function testWithoutATransportTheMailerChooses(): void
    {
        $this->mailer()->send($this->email());

        $sent = $this->sent[0];
        self::assertInstanceOf(Email::class, $sent);
        self::assertFalse($sent->getHeaders()->has('X-Transport'));
    }

    private function mailer(?string $transport = null): HiveMailer
    {
        $sent = &$this->sent;

        return new HiveMailer(new class($sent) implements MailerInterface {
            /**
             * @param list<RawMessage> $sent
             */
            public function __construct(
                private array &$sent,
            ) {
            }

            public function send(RawMessage $message, ?Envelope $envelope = null): void
            {
                $this->sent[] = $message;
            }
        }, $this->volume(), $transport);
    }

    private function volume(): MailVolumeInterface
    {
        $recorded = &$this->recorded;

        return new class($recorded) implements MailVolumeInterface {
            /**
             * @param list<int> $recorded
             */
            public function __construct(
                private array &$recorded,
            ) {
            }

            public function record(int $recipients): void
            {
                $this->recorded[] = $recipients;
            }

            public function lastDay(): int
            {
                return array_sum($this->recorded);
            }
        };
    }

    private function email(): Email
    {
        return new Email()->from('from@example.com')->to('a@example.com')->subject('Hi')->text('Hello');
    }
}
