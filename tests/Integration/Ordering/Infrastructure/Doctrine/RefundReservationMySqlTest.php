<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Ordering\Infrastructure\Doctrine;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Ordering\Domain\Model\Order;
use Yiggle\Hive\Ordering\Domain\Model\Refund;
use Yiggle\Hive\Ordering\Domain\Model\RefundRequest;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

/**
 * Whether the refunds come from one dialog or from two.
 */
final class RefundReservationMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUEST = __DIR__ . '/../../../../Support/Concurrency/reserve-refund.php';

    private const string SETTLE = __DIR__ . '/../../../../Support/Concurrency/settle-refund.php';

    private const string PAYMENT = '0192e7a0-0000-7000-8000-00000000f990';

    private string $order;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $form = new Form('form')->rename('Paid form');
        $submission = new Submission($form, 'submission');
        $submission->recordAnswers([], SearchText::none(), AnswerKeys::none());
        $submission->complete();
        $payment = new SubmissionPayment($submission, 2800, 'EUR', 'test', self::PAYMENT);
        $payment->transitionTo(PaymentStatus::Completed);
        $order = InvoiceFixtures::order($submission);
        $order->followPayment($payment, true, new \DateTimeImmutable());
        $this->em->persist($form);
        $this->em->persist($submission);
        $this->em->persist($payment);
        $this->em->persist($order);
        $this->em->flush();
        $this->order = $order->getId();
    }

    public function testTwoDialogsRefundingEverythingRefundOnce(): void
    {
        $results = ParallelProcesses::run(self::REQUEST, [[$this->order, self::PAYMENT, 'dialog-a'], [$this->order, self::PAYMENT, 'dialog-b']], ['created', 'refused']);

        self::assertSame(['created', 'refused'], $results);
        self::assertSame(2800, (int) $this->connection->fetchOne('SELECT SUM(amount_cents) FROM hive_refunds WHERE order_id = ?', [$this->order]));
    }

    public function testADoubleClickRefundsOnce(): void
    {
        $results = ParallelProcesses::run(self::REQUEST, [[$this->order, self::PAYMENT, 'dialog'], [$this->order, self::PAYMENT, 'dialog']], ['created', 'existing']);

        self::assertSame(['created', 'existing'], $results);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_refunds WHERE order_id = ?', [$this->order]));
    }

    /**
     * Each sees the other's money, so the last one finds the order refunded in full.
     */
    public function testTwoPartsSentBackAtOnceMakeAWhole(): void
    {
        $order = $this->em->find(Order::class, $this->order) ?? self::fail('No order.');
        $payment = $this->em->find(SubmissionPayment::class, self::PAYMENT) ?? self::fail('No payment.');
        $parts = [];
        foreach ([0, 1] as $sequence) {
            $line = (int) $order->getLines()[0]->getId();
            $parts[] = new Refund($order, $payment, $sequence + 1, new RefundRequest('part-' . $sequence, new \DateTimeImmutable()), 1400, [[
                'line' => $line,
                'quantity' => 1,
                'grossMinor' => 1400,
                'netMinor' => 1400,
                'taxMinor' => 0,
            ]]);
        }
        array_map($this->em->persist(...), $parts);
        $this->em->flush();

        ParallelProcesses::run(self::SETTLE, array_map(static fn (Refund $part): array => [$part->getId()], $parts), ['settled']);

        self::assertSame('refunded', $this->connection->fetchOne('SELECT state FROM hive_orders WHERE id = ?', [$this->order]));
        self::assertSame('refunded', $this->connection->fetchOne('SELECT status FROM hive_submission_payment WHERE id = ?', [self::PAYMENT]));
    }
}
