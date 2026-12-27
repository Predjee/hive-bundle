<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;

/**
 * What a price comparison site reads.
 */
final class ProductFeedFunctionalTest extends ShopFunctionalTestCase
{
    public function testEveryItemThatCanBeOrderedIsInTheFeed(): void
    {
        $this->client->disableReboot();
        $urls = self::createStub(CatalogUrlsInterface::class);
        $urls->method('url')->willReturnCallback(static fn (string $key, string $id): string => '/en/products/' . $id);
        self::getContainer()->set(CatalogUrlsInterface::class, $urls);
        [$small, $medium] = $this->shirt->getVariants();
        $this->price($small->getId(), 2495);
        $this->client->request('GET', '/_hive/en/products.xml');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');
        $feed = new \DOMDocument();
        self::assertTrue($feed->loadXML((string) $this->client->getResponse()->getContent()));
        $items = [];
        foreach ($feed->getElementsByTagName('item') as $item) {
            $fields = [];
            foreach ($item->childNodes as $field) {
                $fields[(string) $field->localName] = $field->textContent;
            }
            $items[] = $fields;
        }

        self::assertCount(1, $items, 'The other size has no price, so nobody can order it.');
        self::assertSame('TS-0', $items[0]['id']);
        self::assertSame(['Classic S', '24.95 EUR', 'in_stock', 'no'], [$items[0]['title'], $items[0]['price'], $items[0]['availability'], $items[0]['identifier_exists']]);
        self::assertStringEndsWith('?variant=' . $small->getId(), $items[0]['link'] ?? '');
        self::assertSame($this->shirt->getId(), $items[0]['item_group_id']);
        self::assertStringNotContainsString($medium->getId(), (string) $this->client->getResponse()->getContent());
    }
}
