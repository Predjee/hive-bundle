<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Notification;

use Twig\Environment;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class PlainTextMailFunctionalTest extends FunctionalTestCase
{
    public function testEveryAnswerHasItsOwnLine(): void
    {
        $text = $this->render();

        self::assertStringContainsString("First name: Ann\nLast name: Buyer\nGuests:\n  - Name: Bob\n  - Name: Cas\nPhoto: ann.jpg\nRemarks: -\n", $text);
    }

    public function testThePaymentInstructionsEndEachLineAndTheTermsStartTheirOwn(): void
    {
        $text = $this->render();

        self::assertStringContainsString("Pay to: NL91 ABNA 0417 1643 00 · Walking club\nPlease pay within 14 days.", $text);
    }

    private function render(): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $hiveForm = new Form('plain');
        $hiveForm->rename('Registration');

        return $twig->render('@YiggleHive/notification/mail/form_mail.txt.twig', [
            'hiveForm' => $hiveForm,
            'senderName' => 'Walking club',
            'fields' => [
                [
                    'label' => 'First name',
                    'value' => 'Ann',
                ],
                [
                    'label' => 'Last name',
                    'value' => 'Buyer',
                ],
                [
                    'label' => 'Guests',
                    'value' => [[[
                        'label' => 'Name',
                        'value' => 'Bob',
                    ]], [[
                        'label' => 'Name',
                        'value' => 'Cas',
                    ]]],
                ],
                [
                    'label' => 'Photo',
                    'value' => 'ann.jpg',
                    'files' => [[
                        'name' => 'ann.jpg',
                        'url' => null,
                    ]],
                ],
                [
                    'label' => 'Remarks',
                    'value' => '',
                ],
            ],
            'paymentInstructions' => [
                'amountDue' => '€ 12,50',
                'dueDate' => '16 March 2027',
                'reference' => 'RF18 0000 0000 0012 3',
                'bankAccount' => 'NL91 ABNA 0417 1643 00',
                'accountHolder' => 'Walking club',
                'terms' => 'Please pay within 14 days.',
            ],
            'showData' => true,
            'receipt' => null,
            'reference' => 'ref-1',
        ]);
    }
}
