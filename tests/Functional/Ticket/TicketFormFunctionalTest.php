<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use PHPUnit\Framework\Attributes\DataProvider;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\StepField;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * From an event to a form that sells it, with one press.
 */
final class TicketFormFunctionalTest extends TicketFunctionalTestCase
{
    /**
     * @return iterable<string, array{string, list<array<string, string>>, list<string>}>
     */
    public static function ways(): iterable
    {
        yield 'a number of each' => ['counts', [], ['Mia Bakker', 'Mia Bakker']];
        yield 'person by person' => ['people', [[
            'first_name' => 'Tom',
            'last_name' => 'Bakker',
        ], [
            'first_name' => 'Lea',
            'last_name' => 'Bakker',
        ]], ['Tom Bakker', 'Lea Bakker']];
    }

    /**
     * @param list<array<string, string>> $names
     * @param list<string> $holders
     */
    #[DataProvider('ways')]
    public function testTheFormOfAnEventSellsItsTickets(string $how, array $names, array $holders): void
    {
        $event = $this->event([[
            'id' => 'hall',
            'name' => 'Hall',
        ]], [[
            'name' => 'Floor',
            'opens' => ['hall'],
        ]]);

        $made = $this->json('POST', '/admin/api/hive/forms?locale=en', [
            'title' => 'Night Tide',
            'template' => 'tickets:' . $event['id'] . ':' . $how,
        ]);

        $form = $this->em->find(Form::class, $made['id']) ?? self::fail('No form was made.');
        self::assertSame(['Tickets', 'First name', 'Last name', 'Email address'], array_map(static fn (StepField $field): string => $field->getField()->getLabel(), array_merge(...array_map(static fn (\Yiggle\Hive\Form\Domain\Model\Step $step): array => [...$step->getStepFields()], [...$form->getSteps()]))));
        self::assertSame('email', $form->getMailSettings()->customerMail()->toField());
        [$who, $details] = array_map(static fn (\Yiggle\Hive\Form\Domain\Model\Step $step): string => $step->getUuid(), [...$form->getSteps()]);
        $form->publish();
        $form->changeMailSettings($form->getMailSettings()->withFromEmail('hall@example.test'));
        $this->em->flush();
        $this->em->clear();

        $floor = self::kindOf($event, 'Floor');
        $this->complete($made['id'], [
            $who => [
                'tickets' => $how === 'counts' ? [
                    'counts' => [
                        $floor => 2,
                    ],
                ] : array_map(static fn (int $row): array => [
                    ...$names[$row] ?? [],
                    'ticket' => $floor,
                ], [0, 1]),
            ],
            $details => [
                'first_name' => 'Mia',
                'last_name' => 'Bakker',
                'email' => 'mia@example.test',
            ],
        ]);

        self::assertSame($holders, array_map(static fn (Ticket $ticket): ?string => $ticket->getHolder(), $this->tickets()));
    }
}
