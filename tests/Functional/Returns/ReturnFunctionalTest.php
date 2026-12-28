<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Returns;

use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Uid\Uuid;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Returns\Application\ReturnLink;
use Yiggle\Hive\Returns\Domain\Event\ReturnChangedEvent;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Returns\Infrastructure\Sulu\Inbox\ReturnDetailContributor;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderHandlingInterface;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Event\OrderWithdrawnEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Tests\Functional\Shop\OrdersThroughTheCheckout;
use Yiggle\Hive\Tests\Functional\Shop\ShopFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\ReturnsTestKernel;

/**
 * From "I send it back" until the money is with the customer.
 */
final class ReturnFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string ADMIN = '/admin/api/hive/returns';

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ReturnsTestKernel::class;
    }

    public function testACustomerSendsOneBackAndGetsTheMoney(): void
    {
        $order = $this->sentOrder(3);
        $reference = $order->getSubmission()->getReference();
        $changes = $this->eventsOf(ReturnChangedEvent::class);
        $mails = $this->announce($order, 1, 'too_small', 'It pinches.');

        self::assertSelectorTextContains('.hive-return', $reference . '-R1');
        self::assertResponseHeaderSame('Cache-Control', 'no-store, private');
        self::assertSelectorTextContains('.hive-return__address', 'Kade 1');
        self::assertSelectorTextContains('.hive-return-form', '2 back');
        self::assertCount(2, $mails);
        self::assertStringContainsString('Kade 1', $mails[0]);
        self::assertStringContainsString('It pinches.', $mails[1]);

        $return = $this->onlyReturn();
        self::assertSame(['return_receive', 'return_cancel'], $this->actionsOf($order));
        $line = array_key_first($return->units());
        $before = $this->forSale();
        $this->ask('POST', '/' . $return->getId() . '/receive', [
            'received' => [
                $line => 1,
            ],
            'sellable' => [
                $line => 1,
            ],
            'tellCustomer' => true,
        ]);
        self::assertSame($before + 1, $this->forSale(), 'What is fine can be sold again.');
        self::assertSame([
            'A1' => 8,
        ], $this->onShelves(), 'It is back where it was.');

        self::assertSame(['return_refund', 'return_settle'], $this->actionsOf($order));
        $plan = $this->ask('GET', '/' . $return->getId() . '/refund');
        self::assertSame(['€20.00', []], [$plan['amount'], $plan['beside']]);
        $this->ask('POST', '/' . $return->getId() . '/refund', [
            'with' => [],
        ]);

        self::assertSame(ReturnState::Settled, $this->onlyReturn()->getState());
        self::assertSame(OrderState::PartiallyRefunded, $this->onlyOrder()->getState());
        self::assertSame(['announced', 'received', 'settled'], array_map(static fn (ReturnChangedEvent $event): string => $event->state->value, $changes->getArrayCopy()));
        $this->ask('POST', '/' . $return->getId() . '/refund', [
            'with' => [],
        ], 422);
    }

    public function testWhatIsBrokenIsNotSoldAgain(): void
    {
        $order = $this->sentOrder(2);
        $registered = $this->ask('POST', '/orders/' . $order->getSubmission()->getUuid(), [
            'units' => [
                $this->lineOf($order) => 2,
            ],
            'reason' => 'damaged',
            'tellCustomer' => false,
        ]);
        self::assertStringContainsString('-R1', $registered['message']);
        self::assertSame([], $this->mails(), 'The editor said not to.');
        $return = $this->onlyReturn();
        $before = $this->forSale();
        $this->ask('POST', '/' . $return->getId() . '/receive', [
            'received' => [
                $this->lineOf($order) => 2,
            ],
            'sellable' => [],
        ]);
        self::assertSame($before, $this->forSale());

        $row = $this->ask('GET')['_embedded']['hive_returns'][0];
        self::assertSame([$order->getSubmission()->getUuid(), 'To refund'], [$row['opens'], $row['badges'][0]['text']]);
        $this->ask('POST', '/' . $return->getId() . '/settled');
        self::assertSame(ReturnState::Settled, $this->onlyReturn()->getState());
        self::assertSame(OrderState::Paid, $this->onlyOrder()->getState(), 'The money went back some other way.');
    }

    public function testWhoKeepsItAfterAllCanAnnounceItAgain(): void
    {
        $order = $this->sentOrder(1);
        $this->announce($order, 1);
        self::assertSelectorNotExists('.hive-return-form');
        $this->client->submitForm('I keep it after all');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.hive-return', 'called off');
        self::assertSelectorExists('.hive-return-form');
    }

    public function testAnnouncingAndCallingOffHasAnEnd(): void
    {
        $order = $this->sentOrder(1);
        for ($time = 0; $time < 10; ++$time) {
            $this->announce($order, 1);
            $this->client->submitForm('I keep it after all');
        }
        $this->announce($order, 1);
        self::assertResponseStatusCodeSame(429);
        self::assertSelectorTextContains('[role=alert]', 'too often');
        self::assertCount(10, $this->em->getRepository(CustomerReturn::class)->findAll());
    }

    public function testNothingChosenSaysSo(): void
    {
        $order = $this->sentOrder(2);
        $this->announce($order, 0);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.hive-return-form', 'Choose what you send back.');
    }

    public function testAnOrderThatIsNotSentHasNothingToReturn(): void
    {
        $this->shop();
        $order = $this->paidOrder(1);
        $this->page($order);
        self::assertSelectorTextContains('main', 'not with you yet');
        self::assertSame([], $this->sections($order));
    }

    public function testAfterThePeriodOnlyTheShopTakesItBack(): void
    {
        $order = $this->sentOrder(1);
        $this->em->getConnection()->executeStatement("UPDATE hive_shop_parcels SET sent_at = '2020-01-01 12:00:00'");
        $this->em->clear();
        $this->page($order);
        self::assertSelectorNotExists('.hive-return-form');
        self::assertSelectorTextContains('main', 'You could return this order until');
        self::assertSame(['return_register'], $this->actionsOf($order));
    }

    public function testAnOrderIsFoundByItsNumberAndTheAddressItWasPlacedWith(): void
    {
        $order = $this->sentOrder(1);
        $reference = $order->getSubmission()->getReference();
        foreach ([[$reference, 'somebody@example.test'], ['AAAA-2222', 'jan@example.test'], ['nonsense', '']] as [$number, $email]) {
            $this->find($number, $email);
            self::assertResponseStatusCodeSame(422);
        }
        $this->find(strtolower($reference), 'JAN@example.test');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', $reference);

        $this->client->request('GET', '/_hive/en/return/' . $order->getSubmission()->getUuid());
        self::assertResponseStatusCodeSame(404, 'Only a signed address opens it.');
        $this->expectLoggedErrors('/Not Found/');
    }

    public function testTheShopPaysForTheWayBack(): void
    {
        $this->settings([
            'days' => 30,
            'onSite' => true,
            'label' => 'Practice carrier/back',
            'otherAddress' => true,
            'name' => 'Returns desk',
            'street' => 'Dock 9',
            'postalCode' => '3011 AA',
            'city' => 'Rotterdam',
            'instructions' => 'Ring the bell.',
        ]);
        $order = $this->sentOrder(1);
        $this->announce($order, 1);
        self::assertSelectorTextContains('.hive-return', 'Ring the bell.');
        $label = $this->client->getCrawler()->selectLink('Open the label')->attr('href');
        $this->client->request('GET', (string) $label);
        self::assertResponseHeaderSame('Content-Type', 'image/svg+xml');
        self::assertStringContainsString('Dock 9', (string) $this->client->getResponse()->getContent());
        self::assertSame(['notice', 'documents'], array_map(static fn (SubmissionDetailSection $section): string => $section->type->value, $this->sections($order)));
        $this->ask('GET', '/' . $this->onlyReturn()->getId() . '/label', json: false);

        $refused = $this->settings([
            'otherAddress' => true,
            'street' => '',
        ], 422);
        self::assertStringContainsString('postcode', $refused['message'] ?? $refused['detail'] ?? '');
    }

    public function testWhoWithdrawsSendsEverythingBackAndGetsTheDeliveryCostToo(): void
    {
        $this->shop();
        $method = new DeliveryMethod(Labels::of([
            'en' => 'PostNL',
        ]), DeliveryWay::Send, 'EUR');
        $method->charge([new DeliveryRate([], 500)], 'EUR');
        $this->em->persist($method);
        $this->em->flush();
        $order = $this->paidOrder(2, $method->getId());
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderWithdrawnEvent($order, $order->getSubmission()));
        self::assertCount(0, $this->em->getRepository(CustomerReturn::class)->findAll(), 'Nothing went out, so nothing comes back.');

        $order = $this->send($order);
        $events->dispatch(new OrderWithdrawnEvent($order, $order->getSubmission()));
        $return = $this->onlyReturn();
        self::assertSame([2], array_values($return->units()));
        $this->ask('POST', '/' . $return->getId() . '/receive', [
            'received' => $return->units(),
            'sellable' => $return->units(),
        ]);
        $plan = $this->ask('GET', '/' . $return->getId() . '/refund');
        self::assertSame(['€45.00', true], [$plan['amount'], $plan['beside'][0]['chosen']]);
        self::assertSame('€40.00', $this->ask('GET', '/' . $return->getId() . '/refund?with=')['amount'], 'Unless the editor leaves it out.');
        $this->ask('POST', '/' . $return->getId() . '/refund', [
            'with' => [$plan['beside'][0]['position']],
        ]);
        self::assertSame(OrderState::Refunded, $this->onlyOrder()->getState());
        self::assertSame(ReturnState::Settled, $this->onlyReturn()->getState());
    }

    public function testWhatWasPaidBackAsItNeverCameTakesNothingFromWhatTheCustomerHas(): void
    {
        $this->shop();
        $order = $this->paidOrder(2);
        $handling = self::getContainer()->get(OrderHandlingInterface::class);
        self::assertInstanceOf(OrderHandlingInterface::class, $handling);
        $handling->sendGoods($order->getId(), [
            $this->lineOf($order) => 1,
        ], false);
        $this->json('POST', '/admin/api/hive/submissions/' . $order->getSubmission()->getUuid() . '/refund', [
            'quantities' => [1],
            'idempotencyKey' => Uuid::v7()->toRfc4122(),
        ], 200);
        $this->em->clear();

        $this->announce($this->onlyOrder(), 1, 'damaged');
        $return = $this->onlyReturn();
        self::assertSame([1], array_values($return->units()));
        self::assertTrue($this->ask('GET', '/' . $return->getId() . '/receive')['isBroken']);
    }

    public function testAShopThatWantsNoReturnsOnItsSiteHasNoPage(): void
    {
        $this->settings([
            'days' => 14,
            'onSite' => false,
            'label' => 'by_customer',
        ]);
        $this->client->request('GET', '/_hive/en/return');
        self::assertResponseStatusCodeSame(404);
        $this->expectLoggedErrors('/Not Found/');
    }

    private function sentOrder(int $units): Order
    {
        $this->shop();

        return $this->send($this->paidOrder($units));
    }

    private function send(Order $order): Order
    {
        $handling = self::getContainer()->get(OrderHandlingInterface::class);
        self::assertInstanceOf(OrderHandlingInterface::class, $handling);
        $handling->move($order->getId(), FulfilmentState::Sent);
        $this->em->flush();
        $this->em->clear();

        return $this->onlyOrder();
    }

    private function shop(): void
    {
        $this->stock(10);
        $settings = $this->em->getRepository(ShopSettings::class)->findAll()[0];
        $settings->changeBusiness($settings->business()->withAddress('Shop BV', 'Kade 1', '1234 AB', 'Utrecht'));
        $this->em->flush();
        $this->warehouse('/places', [
            'from' => 'A1',
            'to' => '',
            'reserve' => false,
        ]);
        $this->warehouse('/goods/put-in', [
            'place' => 'A1',
            'item' => $this->small,
            'units' => 10,
            'new' => false,
        ]);
        $this->checkout();
    }

    /**
     * @return list<string> the mails about it; the page after it is another request, which has its own
     */
    private function announce(Order $order, int $units, string $reason = '', string $note = ''): array
    {
        $this->page($order);
        $this->client->submitForm('Announce this return', [
            'units[' . $this->lineOf($order) . ']' => (string) $units,
            'reason' => $reason,
            'note' => $note,
        ]);
        $mails = $this->mails();
        if ($this->client->getResponse()->isRedirection()) {
            $this->client->followRedirect();
        }

        return $mails;
    }

    private function page(Order $order): void
    {
        $link = self::getContainer()->get(ReturnLink::class);
        self::assertInstanceOf(ReturnLink::class, $link);
        $this->client->request('GET', $link->path($order->getSubmission()->getUuid(), 'en'));
        self::assertResponseIsSuccessful();
    }

    private function find(string $reference, string $email): void
    {
        $this->client->request('POST', '/_hive/en/return', [
            'reference' => $reference,
            'email' => $email,
        ]);
    }

    private function lineOf(Order $order): int
    {
        return (int) array_find([...$order->getLines()], static fn ($line): bool => $line->getItemReference() !== null)?->getId();
    }

    private function onlyReturn(): CustomerReturn
    {
        $this->em->clear();
        $returns = $this->em->getRepository(CustomerReturn::class)->findAll();
        self::assertCount(1, $returns);

        return $returns[0];
    }

    /**
     * @return list<string> the texts of the mails about a return, of the last request
     */
    private function mails(): array
    {
        return array_map(static fn (Email $mail): string => (string) $mail->getTextBody(), array_values(array_filter(self::getMailerMessages(), static fn (\Symfony\Component\Mime\RawMessage $mail): bool => $mail instanceof Email && str_contains((string) $mail->getSubject(), '-R'))));
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    private function sections(Order $order): array
    {
        $contributor = self::getContainer()->get(ReturnDetailContributor::class);
        self::assertInstanceOf(ReturnDetailContributor::class, $contributor);

        $this->em->clear();
        $fresh = $this->em->find(Order::class, $order->getId());
        self::assertInstanceOf(Order::class, $fresh);

        return array_values($contributor->sections($fresh->getSubmission(), 'en'));
    }

    /**
     * @return list<string>
     */
    private function actionsOf(Order $order): array
    {
        return array_merge(...array_map(static fn (SubmissionDetailSection $section): array => array_map(static fn (\Yiggle\Hive\Submission\Application\Admin\SectionAction $action): string => $action->key, $section->actions), $this->sections($order)));
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private function settings(array $values, int $status = 200): array
    {
        return $this->json('PUT', '/admin/api/hive/return-settings/returns', $values, $status);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function ask(string $method, string $path = '', array $body = [], int $status = 200, bool $json = true): array
    {
        return $this->json($method, self::ADMIN . $path, $body, $status, $json);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function warehouse(string $path, array $body): void
    {
        $this->json('POST', '/admin/api/hive/warehouse' . $path, $body, null);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function json(string $method, string $url, array $body, ?int $status, bool $json = true): array
    {
        $this->client->request($method, $url, server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: $body === [] ? null : json_encode($body, \JSON_THROW_ON_ERROR));
        if ($status !== null) {
            self::assertResponseStatusCodeSame($status, (string) $this->client->getResponse()->getContent());
        }
        $answer = $json ? json_decode((string) $this->client->getResponse()->getContent(), true) : [];

        return \is_array($answer) ? $answer : [];
    }

    private function forSale(): int
    {
        return (int) $this->em->getConnection()->fetchOne('SELECT on_hand FROM hive_catalog_stock WHERE item_id = ?', [$this->small]);
    }

    /**
     * @return array<string, int>
     */
    private function onShelves(): array
    {
        return array_map(intval(...), $this->em->getConnection()->fetchAllKeyValue('SELECT p.code, g.units FROM hive_warehouse_goods g JOIN hive_warehouse_places p ON p.id = g.place_id'));
    }
}
