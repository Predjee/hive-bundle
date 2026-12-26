<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Tests\Kernel\ShopClosingTestKernel;

/**
 * A shop that hands over to another one.
 */
final class ClosingFunctionalTest extends ShopFunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->price($this->shirt->getId(), 2000);
        $this->em->persist(new ShopSettings());
        $this->em->flush();
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopClosingTestKernel::class;
    }

    public function testNothingIsForSaleAnyMore(): void
    {
        $small = $this->shirt->getVariants()[0]->getId();
        $this->open($small);
        self::assertSelectorNotExists('.hive-catalog-price');
        self::assertSelectorNotExists('form[action$="/cart/add"]');

        $this->client->request('POST', '/_hive/en/cart/add', [
            'product' => $this->shirt->getId(),
            'item' => $small,
            'units' => '1',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a[href$="/checkout"], button[name="checkout"]');
        self::assertStringNotContainsString('€20', (string) $this->client->getResponse()->getContent());
    }

    public function testOrdersCanStillBeHandled(): void
    {
        $this->client->request('GET', '/admin/api/hive/shop/orders');
        self::assertResponseIsSuccessful();

        $check = self::getContainer()->get('test.selling_stopped_check');
        self::assertInstanceOf(SetupCheckInterface::class, $check);
        self::assertSame(CheckStatus::Ok, $check->check()[0]->status);
        self::assertStringContainsString('none is waiting', $check->check()[0]->message);
    }
}
