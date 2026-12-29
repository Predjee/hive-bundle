<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;

/**
 * What somebody gets who bought tickets: about their evening, not about a form.
 */
final class TicketMailFunctionalTest extends TicketFunctionalTestCase
{
    public function testTheMailSaysWhereToBeAndWhen(): void
    {
        $event = $this->json('POST', self::EVENTS, [
            'title' => 'Night Tide; live',
            'place' => 'The Boiler House, Pier 7',
            'parts' => [[
                'id' => 'hall',
                'name' => 'Hall',
                'from' => '2099-05-22T20:30:00',
                'until' => '2099-05-23T01:00:00',
            ]],
            'kinds' => [[
                'id' => 'floor',
                'name' => 'Floor',
                'access' => [[
                    'part' => 'hall',
                    'times' => 1,
                    'per' => 'total',
                ]],
            ]],
        ]);
        $this->form([
            'you' => [
                'email' => ['email', []],
                'tickets' => ['repeatable_group', [
                    'rowFields' => [[
                        'type' => 'choice_with_price',
                        'name' => 'kind',
                        'label' => 'Ticket',
                        'optionSource' => 'tickets:' . $event['id'],
                    ]],
                ]],
            ],
        ]);

        $floor = self::kindOf($event, 'Floor');
        $this->register([
            'you' => [
                'email' => 'mia@example.test',
                'tickets' => [[
                    'kind' => $floor,
                ], [
                    'kind' => $floor,
                ]],
            ],
        ]);

        $mail = $this->mails[0] ?? null;
        self::assertInstanceOf(Email::class, $mail);
        self::assertSame('Your tickets for Night Tide; live', $mail->getSubject());
        $text = (string) $mail->getTextBody();
        self::assertStringContainsString("Night Tide; live\nFriday, May 22, 2099\n8:30 PM – 1:00 AM\nThe Boiler House, Pier 7\n2 × Floor\n", $text);
        self::assertStringContainsString('The Boiler House, Pier 7', (string) $mail->getHtmlBody());

        $calendar = array_find($mail->getAttachments(), static fn (DataPart $file): bool => $file->getContentType() === 'text/calendar');
        self::assertInstanceOf(DataPart::class, $calendar);
        $lines = explode("\r\n", $calendar->getBody());
        self::assertContains('SUMMARY:Night Tide\; live', $lines);
        self::assertContains('LOCATION:The Boiler House\, Pier 7', $lines);
        self::assertCount(1, array_filter($lines, static fn (string $line): bool => $line === 'BEGIN:VEVENT'), 'They come once, with two.');
    }
}
