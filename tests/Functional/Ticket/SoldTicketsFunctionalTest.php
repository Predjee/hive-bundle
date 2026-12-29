<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ticket;

use Yiggle\Hive\Catalog\Application\Product\ProductDirectoryInterface;
use Yiggle\Hive\Catalog\Application\Stock\StockInterface;
use Yiggle\Hive\Tests\Functional\Shop\OrdersThroughTheCheckout;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\ShopTicketTestKernel;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\Ticket;

/**
 * A product of the shop that is a ticket.
 */
final class SoldTicketsFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    public function testWhoBuysTwoGetsTwoTicketsOnceItIsPaid(): void
    {
        $directory = self::getContainer()->get(ProductDirectoryInterface::class);
        self::assertInstanceOf(ProductDirectoryInterface::class, $directory);
        $sku = $directory->skusOf([$this->small])[$this->small];
        $event = $this->event([
            'skus' => [$sku],
        ]);
        self::assertSame([$sku], $event['kinds'][0]['skus']);

        $this->checkout();
        $this->fillCart(2);
        $this->toCheckout();
        $this->customer();
        $this->order();
        self::assertSame([], $this->em->getRepository(Ticket::class)->findAll(), 'Not before it is paid.');
        $this->pay('Paid');
        $this->em->clear();

        $tickets = $this->em->getRepository(Ticket::class)->findAll();
        self::assertSame(['Ten swims', 'Ten swims'], array_map(static fn (Ticket $ticket): ?string => $ticket->getLabel(), $tickets));
        self::assertNotNull($tickets[0]->getHolder(), 'The name of who bought them.');
    }

    public function testTheShopSellsNoMoreThanThereArePlacesAndNothingForWhatIsOff(): void
    {
        $directory = self::getContainer()->get(ProductDirectoryInterface::class);
        self::assertInstanceOf(ProductDirectoryInterface::class, $directory);
        $event = $this->event([
            'skus' => [$directory->skusOf([$this->small])[$this->small]],
            'places' => 2,
        ]);
        $stock = self::getContainer()->get(StockInterface::class);
        self::assertInstanceOf(StockInterface::class, $stock);
        self::assertSame([2, 2], [$stock->onHand($this->small), $stock->onHandOf([$this->small])[$this->small]]);

        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        self::assertSame(2, $stock->onHand($this->small), 'The shop counts what is in a payment itself.');
        $this->pay('Paid');
        self::assertSame(1, $stock->onHand($this->small));

        $occasion = $this->em->find(Occasion::class, $event['id']) ?? self::fail('There is no event.');
        $occasion->callOff(new \DateTimeImmutable());
        $this->em->flush();
        self::assertSame(0, $stock->onHand($this->small));
    }

    public function testAnArticleNumberThatIsNotThereIsRefused(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/ticket-events', self::data([
            'skus' => ['NOT-THERE'],
        ]));

        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('NOT-THERE', (string) $this->client->getResponse()->getContent());
    }

    /**
     * @param array<string, mixed> $kind
     *
     * @return array<string, mixed>
     */
    private function event(array $kind): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/ticket-events', self::data($kind));
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());

        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $kind
     *
     * @return array<string, mixed>
     */
    private static function data(array $kind): array
    {
        return [
            'title' => 'Pool',
            'parts' => [[
                'id' => 'pool',
                'name' => 'Pool',
            ]],
            'kinds' => [[
                'id' => 'ten',
                'name' => 'Ten swims',
                'access' => [[
                    'part' => 'pool',
                    'times' => 10,
                    'per' => 'total',
                ]],
                ...$kind,
            ]],
        ];
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopTicketTestKernel::class;
    }
}
