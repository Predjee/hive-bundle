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
            'text' => [" Emma \n"],
        ]);
        $this->client->followRedirect();
        self::assertSame(['Emma'], $this->texts());

        $this->write('2024', 2);
        self::assertSame(['Emma', '2024', '2024'], $this->texts());
        self::assertSelectorTextContains('.hive-cart__total', '€60.00');
        $this->update(4, ['Emma', '2024', '2024']);
        self::assertSame(['Emma', '2024', '2024', ''], $this->texts());
        self::assertSelectorTextContains('.hive-cart__note', 'Fill in a text for each one');
        $this->update(4, ['Emma', '2024', '2024', '2024']);
        self::assertSelectorNotExists('.hive-cart__note');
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
        self::assertSame(['', ''], $this->texts());
        self::assertSelectorNotExists('.hive-cart__note');
        $this->write('Emma', 1);
        self::assertSame(['Emma', '', ''], $this->texts());

        // Who wants fewer keeps what they wrote.
        $this->update(1, ['Emma', '', '']);
        self::assertSame(['Emma'], $this->texts());
        self::assertSelectorTextContains('.hive-cart__total', '€20.00');
    }

    public function testEachUnitHasATextOfItsOwn(): void
    {
        $this->ask(true);
        $this->write(['Emma', 'Noah', 'A name that is far too long'], 3);
        self::assertSelectorTextContains('.hive-shop-notice', 'Fill in the text');

        $this->write(['Emma', 'Noah', 'Emma'], 3);
        self::assertSame(['Emma', 'Emma', 'Noah'], $this->texts());
    }

    public function testManyUnitsAreCountedPerText(): void
    {
        $this->ask(true);
        $this->write('Emma', 21);
        self::assertSame([], $this->texts());
        self::assertSelectorTextContains('.hive-cart__text', 'Emma');
        $this->write('Noah', 1);
        $this->client->submitForm('Update', [
            'texts[' . $this->small . '][0]' => '2',
        ]);
        $this->client->followRedirect();
        self::assertSame(['Emma', 'Emma', 'Noah'], $this->texts());
    }

    /**
     * @return list<string>
     */
    private function texts(): array
    {
        return array_values($this->client->getCrawler()->filter('.hive-cart__own-texts input')->extract(['value']));
    }

    /**
     * @param list<string> $texts
     */
    private function update(int $units, array $texts): void
    {
        $this->client->request('POST', '/_hive/en/cart', [
            'units' => [
                $this->small => (string) $units,
            ],
            'own_texts' => [
                $this->small => $texts,
            ],
        ]);
        $this->client->followRedirect();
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

    /**
     * @param string|list<string> $text
     */
    private function write(string|array $text, int $units): void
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
