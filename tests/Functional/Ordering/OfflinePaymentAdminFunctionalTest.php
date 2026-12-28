<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Ordering;

use PHPUnit\Framework\Attributes\DataProvider;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Form\Domain\Model\SubmissionSettings;
use Yiggle\Hive\Invoicing\Application\Overdue\OverdueNotices;
use Yiggle\Hive\Invoicing\Domain\Model\FormInvoiceSettings;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceMode;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceType;
use Yiggle\Hive\Ordering\Domain\Event\OrderPlacedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderBuyer;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Ordering\Domain\Model\OrderState;
use Yiggle\Hive\Payment\Domain\Model\FormPaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;
use Yiggle\Hive\Tests\Support\Kernel\Security\TestSecurityChecker;

final class OfflinePaymentAdminFunctionalTest extends FunctionalTestCase
{
    private const string ENDPOINT = '/admin/api/hive/submissions/cash-submission/offline-payment';

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
    }

    public function testTheDialogOffersTheDaysFromTheOrderUpToToday(): void
    {
        $this->placedOrder();

        $options = $this->request('GET', self::ENDPOINT);

        self::assertResponseIsSuccessful();
        self::assertSame(1500, $options['amount']);
        self::assertSame(new \DateTimeImmutable('-2 days')->format('Y-m-d'), $options['placedOn']);
        self::assertSame(new \DateTimeImmutable()->format('Y-m-d'), $options['today']);
        self::assertSame([
            'invoice' => false,
        ], $options['consequences']);
    }

    public function testMarkingPaysTheOrderOnceEvenWhenSentTwice(): void
    {
        $this->placedOrder();
        $yesterday = new \DateTimeImmutable('-1 day')->format('Y-m-d');

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => $yesterday,
        ]);
        self::assertResponseIsSuccessful();
        $paidAt = $this->order()->getPaidAt();
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(OrderState::Paid, $this->order()->getState());
        self::assertSame($yesterday, $paidAt?->format('Y-m-d'));
        self::assertEquals($paidAt, $this->order()->getPaidAt());
        self::assertSame([], $this->em->getRepository(Invoice::class)->findAll());
    }

    public function testAnOnlineOrderCannotBeMarked(): void
    {
        $this->placedOrder(PaymentMode::Online);

        $data = $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('Only an order paid in cash or by transfer can be marked as paid here.', $data['message']);
        self::assertSame(OrderState::Placed, $this->order()->getState());
    }

    public function testADayBeforeTheOrderOrAfterTodayIsRefused(): void
    {
        $this->placedOrder();

        foreach (['-3 days', '+1 day'] as $day) {
            $this->request('POST', self::ENDPOINT, [
                'receivedOn' => new \DateTimeImmutable($day)->format('Y-m-d'),
            ]);
            self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => '14-12-2026',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertInvalid('receivedOn', 'yiggle_hive.validation.day');
        self::assertSame(OrderState::Placed, $this->order()->getState());
    }

    public function testAMarkedPaymentCanBeUndoneUntilAnInvoiceFollows(): void
    {
        $this->placedOrder();
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        $this->request('POST', self::ENDPOINT . '/undo');

        self::assertResponseIsSuccessful();
        self::assertSame(OrderState::Placed, $this->order()->getState());
        self::assertNull($this->order()->getPaidAt());
    }

    public function testAFormThatSendsInvoicesInvoicesTheMarkedPayment(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPayment);
        self::assertTrue($this->request('GET', self::ENDPOINT)['consequences']['invoice']);

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
            'sendInvoice' => false,
        ]);
        self::assertResponseIsSuccessful();
        $data = $this->request('POST', self::ENDPOINT . '/undo');

        self::assertCount(1, $this->em->getRepository(Invoice::class)->findAll());
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('An invoice has already been made for this payment, so it can no longer be undone.', $data['message']);
        self::assertSame(OrderState::Paid, $this->order()->getState());
    }

    public function testAnOrderInvoicedWhenPlacedKeepsItsOneInvoiceOnceMarkedAsPaid(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        $this->em->clear();

        $invoices = $this->em->getRepository(Invoice::class)->findAll();
        self::assertCount(1, $invoices);
        self::assertSame(1500, $invoices[0]->getAmountDueMinor());
        self::assertNotNull($invoices[0]->getDueDate());
        self::assertNotNull($invoices[0]->getPaymentReference());
        self::assertSame(OrderState::Placed, $this->order()->getState());

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);
        self::assertResponseIsSuccessful();

        self::assertCount(1, $this->em->getRepository(Invoice::class)->findAll());
        self::assertSame(OrderState::Paid, $this->order()->getState());
    }

    public function testPartPaymentsAShortRemainderAndAnUndoFollowTheOpenAmount(): void
    {
        $this->placedOrder();
        $today = new \DateTimeImmutable()->format('Y-m-d');

        $data = $this->request('POST', self::ENDPOINT, [
            'receivedOn' => $today,
            'amount' => 600,
        ]);
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('still open', (string) $data['message']);
        self::assertSame(OrderState::Placed, $this->order()->getState());

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => $today,
            'amount' => 890,
        ]);
        $options = $this->request('GET', self::ENDPOINT);
        self::assertSame(10, $options['open']);
        self::assertCount(2, $options['payments']);
        self::assertTrue($options['actions']['settleDifference']);

        $this->request('POST', self::ENDPOINT . '/difference', [
            'settledOn' => $today,
            'reason' => 'Bank charges',
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame(OrderState::Paid, $this->order()->getState());

        $this->request('POST', self::ENDPOINT . '/undo');
        self::assertResponseIsSuccessful();
        self::assertSame(OrderState::Placed, $this->order()->getState());
        self::assertSame(10, $this->order()->getOpenAmount()->minor);
    }

    public function testAnOverpaymentIsPaidBackUpToWhatWasPaidTooMuch(): void
    {
        $this->placedOrder();
        $today = new \DateTimeImmutable()->format('Y-m-d');
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => $today,
            'amount' => 2000,
        ]);
        self::assertSame(-500, $this->request('GET', self::ENDPOINT)['open']);

        $refused = $this->request('POST', self::ENDPOINT . '/pay-back', [
            'paidBackOn' => $today,
            'amount' => 501,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('Enter an amount more than zero, and no more than was paid too much.', $refused['message']);

        $this->request('POST', self::ENDPOINT . '/pay-back', [
            'paidBackOn' => $today,
            'amount' => 500,
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->order()->getOpenAmount()->minor);
    }

    public function testNothingReceivedIsNoDifferenceToSettle(): void
    {
        $this->placedOrder();

        $this->request('POST', self::ENDPOINT . '/difference', [
            'settledOn' => new \DateTimeImmutable()->format('Y-m-d'),
            'reason' => 'Never paid',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame(OrderState::Placed, $this->order()->getState());
    }

    public function testAPaymentOfAnOrderInvoicedWhenPlacedCanStillBeUndone(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        $this->request('POST', self::ENDPOINT . '/undo');

        self::assertResponseIsSuccessful();
        self::assertSame(OrderState::Placed, $this->order()->getState());
        self::assertCount(1, $this->em->getRepository(Invoice::class)->findAll());
    }

    public function testCancellingAnUnpaidInvoicedOrderCreditsItsInvoiceOnce(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));

        $this->request('POST', '/admin/api/hive/submissions/cash-submission/cancel', [
            'releasePlaces' => true,
        ]);
        self::assertResponseIsSuccessful();
        $this->em->clear();

        self::assertSame(OrderState::Cancelled, $this->order()->getState());
        $documents = $this->em->getRepository(Invoice::class)->findBy([], [
            'number' => 'ASC',
        ]);
        self::assertCount(2, $documents);
        self::assertSame(InvoiceType::CreditNote, $documents[1]->getType());
        self::assertSame(-$documents[0]->getTotalMinor(), $documents[1]->getTotalMinor());
        self::assertSame($documents[0]->getNumber(), $documents[1]->getCreditedInvoiceNumber());

        $sales = function (string $from, string $until): array {
            $report = $this->request('GET', '/admin/api/hive/sales-report?basis=placed&from=' . new \DateTimeImmutable($from)->format('Y-m-d') . '&until=' . new \DateTimeImmutable($until)->format('Y-m-d'))['sales'];

            return [$report[0]['gross'], $report[0]['cancelled']];
        };
        self::assertSame([[1500, 0], [-1500, 1500], [0, 1500]], [$sales('-3 days', '-1 day'), $sales('today', 'today'), $sales('-3 days', 'today')], 'What was reported before stays; the cancellation counts on its own day, as the credit note does.');
    }

    public function testCancellingAPartlyPaidOrderKeepsItOpenForARefund(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
            'amount' => 500,
        ]);

        $this->request('POST', '/admin/api/hive/submissions/cash-submission/cancel', [
            'releasePlaces' => true,
        ]);
        self::assertResponseIsSuccessful();

        self::assertSame(OrderState::Placed, $this->order()->getState());
    }

    public function testAnOrderPaidByTransferIsRefundedByHandWithItsCreditNote(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        self::assertNotContains('refund', $this->moneyActions(), 'Nothing came in yet.');
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);
        self::assertContains('refund', $this->moneyActions());
        self::assertNull($this->moneySection()['refundHint']);

        $refund = '/admin/api/hive/submissions/cash-submission/refund';
        self::assertStringContainsString('yourself', $this->request('GET', $refund . '/preview')['sentence']);
        $done = $this->request('POST', $refund, [
            'idempotencyKey' => 'by-hand',
        ]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        self::assertSame(['refunded', true], [$done['status'], str_contains($done['message'], 'recorded')]);
        $this->request('POST', $refund, [
            'idempotencyKey' => 'by-hand',
        ]);
        $this->em->clear();

        self::assertSame(OrderState::Refunded, $this->order()->getState());
        $documents = $this->em->getRepository(Invoice::class)->findBy([], [
            'number' => 'ASC',
        ]);
        self::assertSame([1500, -1500], array_map(static fn (Invoice $invoice): int => $invoice->getTotalMinor(), $documents));
        self::assertNotContains('refund', $this->moneyActions());
    }

    public function testACancelledOrderEndsOnceThePartThatCameInIsPaidBack(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        $today = new \DateTimeImmutable()->format('Y-m-d');
        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => $today,
            'amount' => 500,
        ]);
        $this->request('POST', '/admin/api/hive/submissions/cash-submission/cancel', []);
        self::assertResponseIsSuccessful();

        $detail = $this->request('GET', '/admin/api/hive/submissions/cash-submission?locale=en');
        self::assertStringContainsString('€5.00 of it was not paid back', json_encode($detail, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE));
        self::assertContains('receive_payment', $this->moneyActions());
        self::assertSame(-500, $this->request('GET', self::ENDPOINT)['open']);

        $this->request('POST', self::ENDPOINT . '/pay-back', [
            'paidBackOn' => $today,
            'amount' => 500,
        ]);
        self::assertResponseIsSuccessful((string) $this->client->getResponse()->getContent());
        $this->em->clear();

        self::assertSame(OrderState::Cancelled, $this->order()->getState());
        self::assertCount(2, $this->em->getRepository(Invoice::class)->findAll(), 'The invoice is credited.');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function endpoints(): iterable
    {
        yield 'dialog' => ['GET', self::ENDPOINT];
        yield 'mark' => ['POST', self::ENDPOINT];
        yield 'undo' => ['POST', self::ENDPOINT . '/undo'];
        yield 'difference' => ['POST', self::ENDPOINT . '/difference'];
        yield 'pay back' => ['POST', self::ENDPOINT . '/pay-back'];
    }

    #[DataProvider('endpoints')]
    public function testEveryEndpointNeedsTheEditPermissionOnSubmissions(string $method, string $uri): void
    {
        $this->placedOrder();
        $this->securityChecker()->deny(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT);

        $this->request($method, $uri, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
        self::assertSame(OrderState::Placed, $this->order()->getState());
    }

    public function testThePaneOffersToMarkAsPaidAndThenToUndo(): void
    {
        $this->placedOrder();
        self::assertSame(['receive_payment'], $this->moneyActions());

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        self::assertSame(['refund', 'undo_payment'], $this->moneyActions());
    }

    public function testAnOrderInvoicedWhenPlacedIsNotYetPaidWithWhatIsOpenAndByWhen(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        $this->em->clear();
        $dueDate = $this->em->getRepository(Invoice::class)->findAll()[0]->getDueDate();
        self::assertNotNull($dueDate);

        self::assertSame(['open'], $this->paymentStatuses());
        $money = $this->moneySection();
        self::assertSame('open', $money['status']);
        self::assertSame('Still €15.00 to pay, by ' . \IntlDateFormatter::formatObject($dueDate, [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], 'en') . '.', $money['method']);

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
            'amount' => 500,
        ]);
        self::assertStringStartsWith('Still €10.00 to pay', (string) $this->moneySection()['method']);

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);
        self::assertSame([null], $this->paymentStatuses());
        self::assertNull($this->moneySection()['status']);
    }

    public function testAnOrderWithoutAnInvoiceIsNotYetPaidWithWhatIsOpen(): void
    {
        $this->placedOrder();

        self::assertSame(['open'], $this->paymentStatuses());
        self::assertSame('Still €15.00 to pay.', $this->moneySection()['method']);
    }

    public function testAnUnpaidOrderStaysToDoEvenWhenMarkedHandled(): void
    {
        $this->placedOrder(handled: true);

        self::assertSame(['cash-submission'], $this->ids('not_paid'));
        self::assertSame(['cash-submission'], $this->ids('to_do'));

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);

        self::assertSame([], $this->ids('not_paid'));
        self::assertSame([], $this->ids('to_do'));
    }

    public function testAnInvoicePastItsDueDateIsOverdueUntilItIsPaid(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        $this->em->clear();
        self::assertSame([], $this->ids('overdue'), 'Not overdue before its due date.');

        $this->em->getConnection()->executeStatement('UPDATE hive_invoices SET due_date = ?', [new \DateTimeImmutable('-1 day')->format('Y-m-d')]);
        $this->em->clear();
        self::assertSame(['cash-submission'], $this->ids('overdue'));

        $this->request('POST', self::ENDPOINT, [
            'receivedOn' => new \DateTimeImmutable()->format('Y-m-d'),
        ]);
        self::assertResponseIsSuccessful();
        self::assertSame([], $this->ids('overdue'));
    }

    public function testAnOverdueInvoiceIsToldOnceAndStoredAsTold(): void
    {
        $this->placedOrder(invoiceMode: InvoiceMode::OnPlacement);
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->dispatch(new OrderPlacedEvent($this->order()));
        $this->em->getConnection()->executeStatement('UPDATE hive_invoices SET due_date = ?', [new \DateTimeImmutable('-1 day')->format('Y-m-d')]);
        $this->em->clear();
        $notices = self::getContainer()->get(OverdueNotices::class);
        self::assertInstanceOf(OverdueNotices::class, $notices);

        self::assertSame(1, $notices->notice());
        $this->em->clear();
        self::assertSame(0, $notices->notice(), 'A second run tells it no second time.');
        self::assertNotNull($this->em->getConnection()->fetchOne('SELECT overdue_noticed_at FROM hive_invoices'));
    }

    private function placedOrder(PaymentMode $mode = PaymentMode::Offline, InvoiceMode $invoiceMode = InvoiceMode::Off, bool $handled = false): void
    {
        $form = new Form('cash-walk');
        $form->rename('Walk')->changeSubmissionSettings(new SubmissionSettings(followUp: true));
        $submission = new Submission($form, 'cash-submission');
        $submission->complete();
        if ($handled) {
            $submission->markHandled(new \DateTimeImmutable());
        }
        $this->em->persist($form);
        $this->em->persist($submission);
        $this->em->persist(new FormPaymentSettings($form, new PaymentSettings(
            $mode,
            $mode === PaymentMode::Online ? FakePaymentProvider::ALIAS : null,
        )));
        $this->em->persist(new FormInvoiceSettings($form, $invoiceMode));
        $this->em->persist(new Order($submission, 'EUR', [
            new OrderLine(0, OrderLineKind::Item, new OrderLineText('Walk'), new OrderLineAmounts(1, 1500, true, 1500, 0, 1500)),
        ], new \DateTimeImmutable('-2 days'), new OrderBuyer(paymentMethod: $mode === PaymentMode::Online ? OrderPaymentMethod::Online : OrderPaymentMethod::Offline)));
        $this->em->persist(InvoiceFixtures::completeShop());
        $this->em->flush();
    }

    private function order(): Order
    {
        $order = $this->em->getRepository(Order::class)->findOneBy([
            'submission' => 'cash-submission',
        ]);
        self::assertInstanceOf(Order::class, $order);
        $this->em->refresh($order);

        return $order;
    }

    /**
     * @return list<string>
     */
    private function moneyActions(): array
    {
        return array_column($this->moneySection()['actions'], 'key');
    }

    /**
     * @return array<string, mixed>
     */
    private function moneySection(): array
    {
        $detail = $this->request('GET', '/admin/api/hive/submissions/cash-submission?locale=en');
        self::assertResponseIsSuccessful();
        $money = array_column($detail['sections'], null, 'type')['money'] ?? null;
        self::assertIsArray($money);

        return $money;
    }

    /**
     * @return list<string|null>
     */
    private function paymentStatuses(): array
    {
        $list = $this->request('GET', '/admin/api/hive/forms/cash-walk/submissions');
        self::assertResponseIsSuccessful();

        return array_column($list['_embedded']['hive_submissions'], 'paymentStatus');
    }

    /**
     * @return list<string>
     */
    private function ids(string $chip): array
    {
        $list = $this->request('GET', '/admin/api/hive/forms/cash-walk/submissions?chip=' . $chip);
        self::assertResponseIsSuccessful();

        return array_column($list['_embedded']['hive_submissions'], 'id');
    }

    /**
     * @param array<string, mixed>|null $payload
     *
     * @return array<string, mixed>
     */
    private function request(string $method, string $uri, ?array $payload = null): array
    {
        $this->client->request($method, $uri, server: [
            'CONTENT_TYPE' => 'application/json',
        ], content: $payload !== null ? json_encode($payload, \JSON_THROW_ON_ERROR) : null);

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);

        return \is_array($data) ? $data : [];
    }

    private function securityChecker(): TestSecurityChecker
    {
        /** @var TestSecurityChecker $checker */
        $checker = static::getContainer()->get(TestSecurityChecker::class);

        return $checker;
    }
}
