<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Shared\Domain\Tax\SupplyKind;
use Yiggle\Hive\Shop\Domain\Event\OrderFulfilmentChangedEvent;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Model\Terms;
use Yiggle\Hive\Submission\Domain\Model\Submission;

/**
 * From paid to with the customer, as the editor sees it.
 */
final class OrdersFunctionalTest extends ShopFunctionalTestCase
{
    use OrdersThroughTheCheckout;

    private const string API = '/admin/api/hive/shop/orders';

    public function testBeforeTheFirstOrderTheListSaysWhatToDo(): void
    {
        $todo = static fn (array $steps): array => array_column($steps, 'done', 'key');
        self::assertSame([
            'business' => false,
            'product' => true,
            'delivery' => false,
            'checkout' => false,
        ], $todo($this->load('to_do', '')['start']));

        $this->checkout();
        self::assertTrue($todo($this->load('to_do', '')['start'])['checkout']);
        self::assertStringEndsWith('/_hive/en/catalog/search', $this->load('to_do', '')['productsUrl']);
        self::assertSame([], $this->load('to_do', 'Jansen')['start'], 'A search that finds nothing is no new shop.');
    }

    public function testAProductThatIsRemovedStillHasToGoToWhoOrderedIt(): void
    {
        $uuid = $this->place();
        $this->pay('Paid');
        $this->client->request('DELETE', '/admin/api/hive/catalog/products/' . $this->shirt->getId());
        self::assertResponseIsSuccessful();
        $this->em->clear();

        self::assertStringContainsString('{"quantity":1,"label":"Classic · S"', $this->detail($uuid));
        $this->client->request('GET', self::API . '/' . $uuid . '/packing-slip');
        self::assertSelectorTextContains('tbody tr', '1Classic');
        $this->move($uuid, 'sent');
        self::assertSame(1, $this->counts()['done']);
    }

    public function testAPaidOrderIsToSendUntilItIsSentWithAMailThatFollowsTheParcel(): void
    {
        $uuid = $this->place();
        self::assertSame([
            'to_do' => 0,
            'unpaid' => 1,
            'ready' => 0,
            'done' => 0,
            'all' => 1,
        ], $this->counts());

        $this->pay('Paid');
        self::assertSame(1, $this->counts()['to_do']);
        self::assertSame([['Jan Bakker', 'paid', 'send_open']], array_map(static fn (array $row): array => [$row['customer'], $row['stateKey'], $row['fulfilmentKey']], $this->rows('to_do')));
        self::assertStringContainsString('To send to Jan Bakker, Damrak 1, 1012 AB Amsterdam', $this->detail($uuid));
        self::assertStringContainsString('"tone":"primary"', $this->detail($uuid), 'What has to be done stands out.');

        $this->client->request('GET', self::API . '/' . $uuid . '/packing-slip');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Packing slip');
        self::assertSelectorTextContains('address', 'Jan BakkerDamrak 11012 AB Amsterdam');
        self::assertSelectorTextContains('tbody tr', '1Classic');
        self::assertSelectorTextNotContains('body', '€');

        $this->move($uuid, 'sent', [
            'trackingUrl' => 'javascript:alert(1)',
        ], 422);
        $told = $this->eventsOf(OrderFulfilmentChangedEvent::class);
        $this->move($uuid, 'sent', [
            'trackingUrl' => 'https://track.example.test/3S1',
            'tellCustomer' => true,
        ]);
        self::assertCount(1, $told);
        self::assertSame([FulfilmentState::Sent, 'https://track.example.test/3S1'], [$told[0]?->state, $told[0]?->trackingUrl]);
        self::assertEmailCount(1);
        $mail = self::getMailerMessage();
        self::assertNotNull($mail);
        self::assertEmailHeaderSame($mail, 'Subject', 'Your order is on its way');
        self::assertEmailHtmlBodyContains($mail, 'href="https://track.example.test/3S1"');
        self::assertSame([0, 1], [$this->counts()['to_do'], $this->counts()['done']]);
        self::assertStringNotContainsString('"tone":"primary"', $this->detail($uuid));

        $this->move($uuid, 'sent', [], 422);
        $this->move($uuid, 'open');
        self::assertSame(1, $this->counts()['to_do']);
    }

    public function testTheParcelsOfTodayGoInOneTimeAndWhatWasSentStaysAsItIs(): void
    {
        $uuid = $this->place();
        $this->pay('Paid');

        $this->client->request('GET', '/admin/api/hive/shop/packing-slips?ids=' . $uuid);
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'section');
        self::assertSelectorTextContains('address', 'Jan Bakker');

        $this->client->jsonRequest('POST', '/admin/api/hive/shop/order-batches/handed-over', [
            'ids' => [$uuid],
            'tellCustomer' => true,
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame('Finished: 1.', $this->message());
        self::assertSame(['send_sent'], array_column($this->rows('done'), 'fulfilmentKey'));

        $this->client->jsonRequest('POST', '/admin/api/hive/shop/order-batches/handed-over', [
            'ids' => [$uuid],
        ]);
        self::assertSame('Finished: 0. Left as they were: 1.', $this->message());
    }

    public function testTheMailSaysWhatTheCheckoutsEmailsTabHolds(): void
    {
        $uuid = $this->place();
        $this->pay('Paid');
        $this->client->jsonRequest('GET', '/admin/api/hive/forms/checkout');
        /** @var array<string, mixed> $form */
        $form = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertTrue($form['sellsProducts']);
        $this->client->jsonRequest('PUT', '/admin/api/hive/forms/checkout', [
            'sentMailSubject' => 'On the way to you',
            'sentMailText' => '<p>Packed by hand.</p>',
        ] + array_diff_key($form, [
            'steps' => true,
        ]));
        self::assertResponseIsSuccessful();

        $this->move($uuid, 'sent', [
            'tellCustomer' => true,
        ]);
        $mail = self::getMailerMessage();
        self::assertNotNull($mail);
        self::assertEmailHeaderSame($mail, 'Subject', 'On the way to you');
        self::assertEmailHtmlBodyContains($mail, 'Packed by hand.');
    }

    public function testAPaidOrderThatIsCancelledIsNotToSendAnyMore(): void
    {
        $uuid = $this->place();
        $this->pay('Paid');
        self::assertTrue($this->proposesToRelease($uuid), 'What nobody sent is still there to sell.');
        self::assertStringNotContainsString('was not paid back', $this->detail($uuid));
        $this->client->jsonRequest('POST', '/admin/api/hive/submissions/' . $uuid . '/cancel');
        self::assertResponseIsSuccessful();
        self::assertSame('The order is cancelled.', $this->message());
        self::assertStringContainsString('€20.00 of it was not paid back', $this->detail($uuid));

        self::assertSame(0, $this->counts()['to_do']);
        self::assertSame('cancelled', $this->rows('all')[0]['stateKey']);
        $this->move($uuid, 'sent', [], 422);
    }

    public function testWhatWasSentIsNotPutBackInStockByItself(): void
    {
        $uuid = $this->place();
        $this->pay('Paid');
        $this->move($uuid, 'sent');

        self::assertFalse($this->proposesToRelease($uuid));
    }

    public function testAServiceIsNeverToSend(): void
    {
        $terms = new Terms($this->shirt->getId(), $this->shirt->getId());
        $terms->supply(SupplyKind::Service);
        $this->em->persist($terms);
        $this->em->flush();
        $uuid = $this->place();
        $this->pay('Paid');

        self::assertSame([0, 1], [$this->counts()['to_do'], $this->counts()['all']]);
        $this->move($uuid, 'sent', [], 422);
    }

    public function testAnOrderFindsItsWayByNameAndGoesWithItsSubmission(): void
    {
        $uuid = $this->place();
        self::assertCount(1, $this->rows('all', 'bakker'));
        self::assertCount(0, $this->rows('all', 'jansen'));

        $this->em->clear();
        $submission = $this->em->find(Submission::class, $uuid);
        self::assertNotNull($submission);
        $this->em->getConnection()->executeStatement('PRAGMA foreign_keys = ON');
        $this->em->remove($submission);
        $this->em->flush();
        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM hive_shop_fulfilments'));
    }

    private function place(): string
    {
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        self::assertResponseRedirects();

        return $this->onlyOrder()->getSubmission()->getUuid();
    }

    private function proposesToRelease(string $uuid): bool
    {
        $this->client->request('GET', '/admin/api/hive/submissions/' . $uuid . '/cancel');
        self::assertResponseIsSuccessful();
        $options = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($options);

        return $options['release'] === true;
    }

    private function message(): string
    {
        $answer = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($answer);

        return (string) $answer['message'];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function move(string $uuid, string $state, array $data = [], int $status = 200): void
    {
        $this->client->jsonRequest('POST', self::API . '/' . $uuid . '/' . $state, $data);
        self::assertResponseStatusCodeSame($status);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return array_column($this->load('all', '')['counts'], 'count', 'key');
    }

    /**
     * @return list<array<string, string|null>>
     */
    private function rows(string $chip, string $search = ''): array
    {
        return $this->load($chip, $search)['_embedded']['hive_shop_orders'];
    }

    /**
     * @return array{_embedded: array{hive_shop_orders: list<array<string, string|null>>}, counts: list<array{key: string, count: int}>, start: list<array{key: string, done: bool}>, productsUrl: string}
     */
    private function load(string $chip, string $search): array
    {
        $this->client->request('GET', self::API . '?' . http_build_query([
            'chip' => $chip,
            'search' => $search,
        ]));
        self::assertResponseIsSuccessful();
        /** @var array{_embedded: array{hive_shop_orders: list<array<string, string|null>>}, counts: list<array{key: string, count: int}>, start: list<array{key: string, done: bool}>, productsUrl: string} */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }

    private function detail(string $uuid): string
    {
        $this->client->request('GET', '/admin/api/hive/submissions/' . $uuid);
        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);

        return json_encode($data, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }
}
