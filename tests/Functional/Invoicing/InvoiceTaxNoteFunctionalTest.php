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

    public function testAnExemptPriceSaysWhyNoTaxIsCharged(): void
    {
        self::assertStringContainsString('Deze levering is vrijgesteld van btw.', $this->render(creditedNumber: null, exempt: true));
    }

    public function testASellerWithoutTaxSaysSoAndNothingAboutAnExemption(): void
    {
        $note = $this->render(creditedNumber: null, charged: false);

        self::assertStringContainsString('Er wordt geen belasting berekend.', $note);
        self::assertStringNotContainsString('vrijgesteld', $note);
    }

    private function render(?string $creditedNumber, bool $exempt = false, bool $charged = true): string
    {
        $twig = self::getContainer()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $translator = self::getContainer()->get('translator');
        self::assertInstanceOf(LocaleAwareInterface::class, $translator);
        $translator->setLocale('nl');

        return $twig->render('@YiggleHive/invoicing/blocks/tax_note.html.twig', [
            'invoice' => [
                'locale' => 'nl',
                'tax' => [
                    'reverseCharged' => false,
                    'charged' => $charged,
                    'exempt' => $exempt,
                    'nameInSentence' => 'btw',
                ],
                'payment' => null,
                'creditedNumber' => $creditedNumber,
            ],
        ]);
    }
}
