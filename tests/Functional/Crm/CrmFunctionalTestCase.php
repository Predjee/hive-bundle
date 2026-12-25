<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Yiggle\Hive\Tests\Functional\Shop\OrdersThroughTheCheckout;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\CrmTestKernel;
use Yiggle\Hive\Tests\Support\Crm\InMemoryPeople;

/**
 * People come from the orders they place.
 */
abstract class CrmFunctionalTestCase extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return CrmTestKernel::class;
    }

    /**
     * @param array<string, string> $customer
     */
    protected function place(array $customer = []): void
    {
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer($customer);
        $this->order();
    }

    protected function people(): InMemoryPeople
    {
        $people = self::getContainer()->get(InMemoryPeople::class);
        self::assertInstanceOf(InMemoryPeople::class, $people);

        return $people;
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(string $url): array
    {
        $this->client->jsonRequest('GET', $url);
        self::assertResponseIsSuccessful();

        return (array) json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
