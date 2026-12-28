<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

/**
 * What a customer in a hurry does: back from the payment page, and the thanks once more.
 */
final class SecondThoughtsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string CHECKOUT = '/_hive/en/checkout';

    public function testWhoGoesBackFromThePaymentPageFindsWhatTheyFilledIn(): void
    {
        $this->checkout();
        $this->toThePaymentPage();

        $this->client->request('GET', self::CHECKOUT);
        self::assertSelectorExists('button[name$="[finish]"]');
        $this->client->submit($this->client->getCrawler()->filter('button[name$="[back]"]')->form());
        self::assertInputValueSame('hive_flow[customer][last_name]', 'Bakker');
    }

    public function testWhoSaysNoToThePaymentCanChangeTheOrderWithoutTypingItAgain(): void
    {
        $this->checkout();
        $this->toThePaymentPage();
        $this->pay('Cancelled');
        $this->client->request('GET', self::CHECKOUT);

        $again = $this->client->getCrawler()->filter('button[name="hive_again"]');
        self::assertCount(1, $again);
        $this->client->submit($again->form());
        $this->client->followRedirect();
        self::assertSelectorExists('button[name$="[finish]"]');
    }

    public function testThePaidOrderIsStillThereAfterReloadingAndTheNextOneStartsEmpty(): void
    {
        $this->checkout();
        $this->toThePaymentPage();
        $this->pay('Paid');
        $reference = $this->onlyOrder()->getSubmission()->getReference();

        foreach (['once', 'and again', 'and after the mail'] as $time) {
            $this->client->request('GET', self::CHECKOUT);
            self::assertSelectorTextContains('body', $reference, $time);
        }

        $this->fillCart(1);
        $this->toCheckout();
        self::assertSelectorTextNotContains('body', $reference);
        self::assertInputValueSame('hive_flow[customer][last_name]', '');
    }

    private function toThePaymentPage(): void
    {
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
    }
}
