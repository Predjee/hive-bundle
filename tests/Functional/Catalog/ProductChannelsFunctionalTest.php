<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Support\Catalog\TestSalesChannels;

/**
 * Two websites, and not everything on both.
 */
final class ProductChannelsFunctionalTest extends ShopFunctionalTestCase
{
    public function testAProductIsOnlyOnTheWebsitesItIsShownOn(): void
    {
        $this->client->disableReboot();
        $url = '/admin/api/hive/catalog/products/' . $this->shirt->getId() . '?locale=en';
        $form = $this->json('GET', $url);
        self::assertArrayNotHasKey('shownOn', $form, 'With one website there is nothing to choose.');
        $channels = $this->channels();
        $channels->channels = [
            'retail' => 'Retail',
            'trade' => 'Trade',
        ];
        $form = $this->json('GET', $url);
        self::assertSame(['retail', 'trade'], $form['shownOn']);
        $form['shownOn'] = ['trade'];
        self::assertSame(['trade'], $this->json('PUT', $url, $form)['shownOn']);

        $query = self::getContainer()->get(ShownProductsQueryInterface::class);
        self::assertInstanceOf(ShownProductsQueryInterface::class, $query);
        foreach ([
            'trade' => [200, 1],
            'retail' => [404, 0],
        ] as $channel => [$status, $count]) {
            $channels->current = $channel;
            if ($status === 404) {
                $this->expectLoggedErrors('/NotFoundHttpException/');
            }
            $this->client->request('GET', '/test-catalog/products/' . $this->shirt->getId());
            self::assertResponseStatusCodeSame($status, $channel);
            self::assertSame($count, $query->count('en', null, false, []));
            $this->client->request('GET', '/_hive/en/catalog/search');
            self::assertSelectorCount($count, '.hive-catalog-card');
        }
    }

    public function testManyAtOnceIsOfferedWithMoreWebsites(): void
    {
        $operations = self::getContainer()->get(BulkOperations::class);
        self::assertInstanceOf(BulkOperations::class, $operations);
        self::assertArrayNotHasKey('channels', $operations->all());
        $this->channels()->channels = [
            'retail' => 'Retail',
            'trade' => 'Trade',
        ];
        self::assertArrayHasKey('channels', $operations->all());
    }

    private function channels(): TestSalesChannels
    {
        $channels = self::getContainer()->get(TestSalesChannels::class);
        self::assertInstanceOf(TestSalesChannels::class, $channels);

        return $channels;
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
