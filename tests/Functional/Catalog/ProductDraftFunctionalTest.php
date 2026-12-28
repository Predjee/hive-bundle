<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Catalog\Application\View\ProductPreviewInterface;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;

/**
 * Prepared today, live when it is right.
 */
final class ProductDraftFunctionalTest extends ShopFunctionalTestCase
{
    private const string API = '/admin/api/hive/catalog/products';

    public function testChangesWaitUntilTheyArePublished(): void
    {
        $this->client->disableReboot();
        $url = self::API . '/' . $this->shirt->getId();
        $form = $this->json('GET', $url . '?locale=en');
        self::assertSame([null, true], [$form['draftSavedAt'], $form['mayPublish']]);

        $form['value_name'] = 'Classic II';
        $saved = $this->json('PUT', $url . '?locale=en&action=draft', $form);
        self::assertSame('Classic II', $saved['value_name']);
        self::assertNotNull($saved['draftSavedAt']);
        $preview = self::getContainer()->get(ProductPreviewInterface::class);
        self::assertInstanceOf(ProductPreviewInterface::class, $preview);
        self::assertSame('Classic II', $preview->view($this->shirt->getId(), [], 'en')?->name(), 'The preview shows it before anything is typed.');
        $this->open();
        self::assertSelectorTextSame('h1', 'Classic');
        $list = $this->json('GET', self::API . '?locale=en&chip=draft');
        self::assertSame([[$this->shirt->getId(), true], 1], [[$list['_embedded']['hive_catalog_products'][0]['id'], $list['_embedded']['hive_catalog_products'][0]['hasDraft']], array_column($list['counts'], 'count', 'key')['draft']]);

        $published = $this->json('PUT', $url . '?locale=en&action=publish', $this->json('GET', $url . '?locale=en'));
        self::assertNull($published['draftSavedAt']);
        $this->open();
        self::assertSelectorTextSame('h1', 'Classic II');

        $this->json('PUT', $url . '?locale=en&action=draft', [
            'value_name' => 'Oops',
        ] + $published);
        $this->client->jsonRequest('DELETE', $url . '/draft?locale=en');
        self::assertResponseStatusCodeSame(204);
        self::assertSame(['Classic II', null], array_values(array_intersect_key($this->json('GET', $url . '?locale=en'), array_flip(['value_name', 'draftSavedAt']))));
    }

    /**
     * An editor writes a text for an hour. Meanwhile the shop sells, and a colleague changes something else.
     */
    public function testSavingAPageThatWasOpenForLongUndoesNothingOfOthers(): void
    {
        $this->client->disableReboot();
        $url = self::API . '/' . $this->shirt->getId() . '?locale=en';
        [$small, $large] = $this->shirt->getVariants();
        $form = $this->json('GET', $url);
        $form['variants'][0]['stock'] = 10;
        $form['variants'][1]['stock'] = 20;
        $mine = $this->json('PUT', $url, $form);
        $colleague = $this->json('GET', $url);

        $stock = self::getContainer()->get(StockInterface::class);
        self::assertInstanceOf(StockInterface::class, $stock);
        $stock->take($small->getId(), 3);
        $stock->take($large->getId(), 5);
        $colleague['externalId'] = 'ERP-1';
        $this->json('PUT', $url, $colleague);

        $mine['value_name'] = 'Classic II';
        $mine['variants'][1]['stock'] = '22';
        $saved = $this->json('PUT', $url, $mine);

        self::assertSame(['Classic II', 'ERP-1'], [$saved['value_name'], $saved['externalId']]);
        self::assertSame([7, 17], array_column($saved['variants'], 'stock'), 'What was sold stays sold; two more were found of the other.');
        self::assertSame([7, 17], array_column($this->json('PUT', $url, $saved)['variants'], 'stock'), 'Saving again changes nothing.');

        $open = $this->json('GET', $url);
        array_pop($saved['variants']);
        self::assertCount(1, $this->json('PUT', $url, $saved)['variants'], 'A variant can still be taken out.');
        self::assertCount(1, $this->json('PUT', $url, $open)['variants'], 'And stays out when somebody saves a page that still has it.');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function json(string $method, string $url, array $data = []): mixed
    {
        $this->client->jsonRequest($method, $url, $data);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
