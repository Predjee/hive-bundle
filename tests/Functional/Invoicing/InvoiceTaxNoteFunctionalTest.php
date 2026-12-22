<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Invoicing;

use Symfony\Contracts\Translation\LocaleAwareInterface;
use Twig\Environment;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;

final class InvoiceTaxNoteFunctionalTest extends FunctionalTestCase
{
    public function testAnInvoiceThatAsksForNothingSaysItIsPaid(): void
    {
        $note = $this->render(creditedNumber: null);

        self::assertStringContainsString('Dit bedrag is betaald.', $note);
        self::assertStringNotContainsString('teruggestort', $note);
    }

    public function testACreditNoteSaysTheMoneyWentBack(): void
    {
        $note = $this->render(creditedNumber: '2027-0001');

        self::assertStringContainsString('Dit bedrag is teruggestort.', $note);
        self::assertStringNotContainsString('betaald', $note);
    }

    private function render(?string $creditedNumber): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(LocaleAwareInterface::class, $translator);
        $translator->setLocale('nl');

        return $twig->render('@YiggleHive/invoicing/blocks/tax_note.html.twig', [
            'invoice' => [
                'tax' => [
                    'reverseCharged' => false,
                    'charged' => true,
                ],
                'payment' => null,
                'creditedNumber' => $creditedNumber,
            ],
        ]);
    }
}
