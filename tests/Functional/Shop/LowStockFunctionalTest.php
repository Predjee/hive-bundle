<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mime\Email;
use Yiggle\Hive\Catalog\Application\Stock\LowStockLevelsInterface;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shop\Domain\Event\StockRanLowEvent;

final class LowStockFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testTheOrderThatReachesTheNumberMailsTheShopAndTheNextOneDoesNot(): void
    {
        $this->shirt->getProductType()->markLowStockAt(2);
        $this->em->flush();
        $settings = $this->em->getRepository(ShopSettings::class)->findOneBy([]);
        self::assertInstanceOf(ShopSettings::class, $settings);
        $settings->changeInvoicing($settings->invoicing()->withInvoiceEmail('stock@example.test'));
        $this->em->flush();
        $this->stock(3);
        $this->checkout();
        $told = $this->eventsOf(StockRanLowEvent::class);
        $mails = $this->eventsOf(SentMessageEvent::class);

        $this->place();
        self::assertCount(0, $told, 'Units that are only held are still there.');
        $this->pay('Paid');

        self::assertCount(1, $told);
        self::assertSame([$this->small, 2], [$told[0]?->items[0]->itemId, $told[0]?->items[0]->left]);
        $mail = $mails[0]?->getMessage()->getOriginalMessage();
        self::assertInstanceOf(Email::class, $mail);
        self::assertEmailAddressContains($mail, 'To', 'stock@example.test');
        self::assertStringStartsWith('Running low: Classic', (string) $mail->getSubject());
        self::assertStringContainsString(': 2 left', (string) $mail->getTextBody());

        $this->client->getCookieJar()->clear();
        $this->place();
        $this->pay('Paid');
        self::assertCount(1, $told);
    }

    public function testAnItemHasItsNumberAlsoWhenTheCatalogueDoesNotCountIt(): void
    {
        $this->shirt->getProductType()->markLowStockAt(2);
        $this->em->flush();
        $levels = self::getContainer()->get(LowStockLevelsInterface::class);
        self::assertInstanceOf(LowStockLevelsInterface::class, $levels);

        self::assertSame([
            $this->small => 2,
        ], $levels->lowLevelsOf([$this->small, 'unknown']));
    }

    private function place(): void
    {
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
    }
}
