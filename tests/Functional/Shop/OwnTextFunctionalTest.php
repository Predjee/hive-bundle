<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Shop\Application\Catalog\TermsFields;
use Yiggle\Hive\Shop\Application\Fulfilment\PackedItem;

final class OwnTextFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testWhatTheCustomerWritesGoesAlongToThePackingSlip(): void
    {
        $this->checkout();
        $this->ask(true);

        $this->client->request('GET', '/test-catalog/products/' . $this->shirt->getId() . '?variant=' . $this->small);
        self::assertSelectorTextContains('.hive-shop-order__text', 'Name to engrave');
        $this->client->submitForm('Add to cart', [
            'text' => " Emma \n",
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__text', 'Emma');

        $this->write('2024', 2);
        self::assertSame(['Emma', '2024'], $this->client->getCrawler()->filter('.hive-cart__texts li span')->extract(['_text']));
        self::assertSelectorTextContains('.hive-cart__total', '€60.00');
        $this->client->submitForm('Update', [
            'texts[' . $this->small . '][1]' => '3',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__total', '€80.00');

        $this->toCheckout();
        $this->customer();
        self::assertStringContainsString('Emma · 3 × 2024', (string) $this->client->getResponse()->getContent());
        $this->order();
        $this->pay('Paid');
        $lines = [...$this->onlyOrder()->getLines()];
        self::assertSame("Emma\n3 × 2024", $lines[0]->getCustomerText());
        self::assertSame("Emma\n3 × 2024", PackedItem::of($lines)[0]->customerText);
    }

    public function testATextThatIsMissingOrTooLongIsAskedAgain(): void
    {
        $this->ask(true);
        foreach (['', '12345678901'] as $text) {
            $this->write($text, 1);
            self::assertSelectorTextContains('.hive-shop-notice', 'Fill in the text');
            self::assertSelectorNotExists('.hive-cart__line');
        }
    }

    public function testWithoutATextIsFineWhenItIsNotRequired(): void
    {
        $this->ask(false);
        $this->write('', 2);
        self::assertSelectorNotExists('.hive-cart__texts');
        $this->write('Emma', 1);
        self::assertSame(['Without a text', 'Emma'], $this->client->getCrawler()->filter('.hive-cart__texts li span')->extract(['_text']));

        $this->client->submitForm('Update', [
            'texts[' . $this->small . '][0]' => '0',
        ]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-cart__text', 'Emma');
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');
    }

    private function ask(bool $isRequired): void
    {
        $fields = self::getContainer()->get(TermsFields::class);
        self::assertInstanceOf(TermsFields::class, $fields);
        $fields->write($this->shirt->getId(), $this->shirt->getId(), [
            TermsFields::TEXT => 'Name to engrave',
            TermsFields::TEXT_LENGTH => '10',
            TermsFields::TEXT_REQUIRED => $isRequired,
        ], 'en');
        $this->em->flush();
    }

    private function write(string $text, int $units): void
    {
        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->shirt->getId(),
            'item' => $this->small,
            'units' => (string) $units,
            'text' => $text,
        ]);
        $this->client->followRedirect();
    }
}
