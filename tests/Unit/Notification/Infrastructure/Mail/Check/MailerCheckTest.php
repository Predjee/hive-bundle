<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Notification\Infrastructure\Mail\Check;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Notification\Infrastructure\Mail\Check\MailerCheck;

final class MailerCheckTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function senders(): iterable
    {
        yield 'a real address' => ['shop@example.test', 'ok'];
        yield 'an address the mailer refuses' => ['example@localhost', 'error'];
        yield 'the placeholder' => [MailerCheck::PLACEHOLDER_SENDER, 'warning'];
        yield 'none' => ['', 'warning'];
    }

    #[DataProvider('senders')]
    public function testTheSenderPassesOnlyWhenMailsCanBeSentFromIt(string $sender, string $status): void
    {
        $check = new MailerCheck([
            'main' => 'smtp://localhost',
        ], [
            'notifiers' => [
                'email' => [
                    'default_from_email' => $sender,
                ],
            ],
        ]);

        self::assertSame($status, $check->check()[1]->status->value);
    }
}
