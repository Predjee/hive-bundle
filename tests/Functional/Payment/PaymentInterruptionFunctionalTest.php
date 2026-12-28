<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Payment;

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Domain\Event\OrderPaidEvent;
use Yiggle\Hive\Ordering\Domain\Event\OrderRefundedEvent;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\OrderLine;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineAmounts;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineKind;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineText;
use Yiggle\Hive\Payment\Application\PaymentsLeftOpen;
use Yiggle\Hive\Payment\Application\ProviderPayment;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Payment\Infrastructure\Fake\FakePaymentProvider;
use Yiggle\Hive\Submission\Domain\Event\SubmissionCompletedEvent;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;
use Yiggle\Hive\Tests\Functional\FunctionalTestCase;
use Yiggle\Hive\Tests\Support\Submission\Submissions;

/**
 * Something breaks between "the customer paid" and "everybody knows".
 */
final class PaymentInterruptionFunctionalTest extends FunctionalTestCase
{
    private const string REFERENCE = 'fake_interrupted';

    private const string PAYMENT = '0192e7a0-0000-7000-8000-00000000f401';

    /**
     * @var list<string>
     */
    private array $told = [];

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->client->disableReboot();
        $form = new Form('interrupted');
        $form->rename('Interrupted');
        $submission = Submissions::make($form, 'interrupted', data: [], status: SubmissionStatus::AwaitingPayment);
        $this->em->persist($form);
        $this->em->persist($submission);
        $this->em->persist(new Order($submission, 'EUR', [new OrderLine(0, OrderLineKind::Item, new OrderLineText('Ticket'), new OrderLineAmounts(1, 1000, true, 1000, 0, 1000))], new \DateTimeImmutable()));
        $this->em->persist(new SubmissionPayment($submission, 1000, 'EUR', FakePaymentProvider::ALIAS, self::PAYMENT)->recordCheckout(self::REFERENCE));
        $this->em->flush();
    }

    public function testWhatFailedAfterThePaymentWasStoredIsToldByTheNextWebhookOnce(): void
    {
        $this->provider()->report(self::REFERENCE, new ProviderPayment(PaymentStatus::Completed));
        $this->failOnceOn(SubmissionCompletedEvent::class);
        $this->expectLoggedErrors('/^Payment webhook: Processing failed$/');

        self::assertSame(500, $this->webhook());
        self::assertSame(['completed', 'paid', 'completed'], $this->states(), 'The money is known, whatever a listener does.');
        self::assertSame([OrderPaidEvent::class, SubmissionCompletedEvent::class], $this->told);

        $this->told = [];
        self::assertSame(200, $this->webhook());
        self::assertSame([OrderPaidEvent::class, SubmissionCompletedEvent::class], $this->told);

        $this->told = [];
        self::assertSame(200, $this->webhook());
        self::assertSame([], $this->told);
    }

    public function testWithoutAnotherWebhookTheWorkerFinishesIt(): void
    {
        $this->provider()->report(self::REFERENCE, new ProviderPayment(PaymentStatus::Completed));
        $this->failOnceOn(OrderPaidEvent::class);
        $this->expectLoggedErrors('/^Payment webhook: Processing failed$/');
        $this->webhook();
        $this->agePayment();

        $this->told = [];
        $this->followOpenPayments();
        $this->followOpenPayments();

        self::assertSame([OrderPaidEvent::class, SubmissionCompletedEvent::class], $this->told);
    }

    public function testAPaymentWhoseWebhookNeverCameIsAskedAbout(): void
    {
        $this->provider()->report(self::REFERENCE, new ProviderPayment(PaymentStatus::Completed));

        $this->followOpenPayments();
        self::assertSame(['open', 'placed', 'awaiting_payment'], $this->states(), 'The customer may still be paying.');

        $this->agePayment();
        $this->followOpenPayments();
        self::assertSame(['completed', 'paid', 'completed'], $this->states());
    }

    public function testARefundNobodyHeardOfIsToldOnceByTheNextWebhook(): void
    {
        $this->provider()->report(self::REFERENCE, new ProviderPayment(PaymentStatus::Completed));
        $this->webhook();
        $this->provider()->report(self::REFERENCE, new ProviderPayment(PaymentStatus::Refunded, refundedMinor: 1000));
        $this->failOnceOn(OrderRefundedEvent::class);
        $this->expectLoggedErrors('/^Payment webhook: Processing failed$/');

        self::assertSame(500, $this->webhook());
        self::assertSame(['refunded', 'refunded', 'completed'], $this->states());

        $this->told = [];
        self::assertSame(200, $this->webhook());
        self::assertSame(200, $this->webhook());
        self::assertSame([OrderRefundedEvent::class], $this->told);
        self::assertSame(1, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM hive_refunds'));
    }

    private function webhook(): int
    {
        $this->client->request('POST', '/_hive/webhook/' . FakePaymentProvider::ALIAS, [
            'id' => self::REFERENCE,
        ]);

        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * @param class-string $broken
     */
    private function failOnceOn(string $broken): void
    {
        $events = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $isBroken = true;
        foreach ([OrderPaidEvent::class, SubmissionCompletedEvent::class, OrderRefundedEvent::class] as $event) {
            $events->addListener($event, function () use ($event, $broken, &$isBroken): void {
                $this->told[] = $event;
                if ($event === $broken && $isBroken) {
                    $isBroken = false;

                    throw new \RuntimeException('A listener of the host broke.');
                }
            }, -1000);
        }
    }

    private function agePayment(): void
    {
        $this->em->getConnection()->executeStatement('UPDATE hive_submission_payment SET created_at = ?', [new \DateTimeImmutable('-1 hour')->format('Y-m-d H:i:s')]);
    }

    private function followOpenPayments(): void
    {
        // As a worker does between two messages.
        $doctrine = self::getContainer()->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $doctrine);
        $doctrine->resetManager();
        $open = self::getContainer()->get(PaymentsLeftOpen::class);
        self::assertInstanceOf(PaymentsLeftOpen::class, $open);
        $open->follow();
    }

    /**
     * @return list<string>
     */
    private function states(): array
    {
        $connection = $this->em->getConnection();

        return array_map(static fn (string $sql): string => (string) $connection->fetchOne($sql), [
            'SELECT status FROM hive_submission_payment',
            'SELECT state FROM hive_orders',
            'SELECT status FROM hive_submission',
        ]);
    }

    private function provider(): FakePaymentProvider
    {
        $provider = self::getContainer()->get(FakePaymentProvider::class);
        self::assertInstanceOf(FakePaymentProvider::class, $provider);

        return $provider;
    }
}
