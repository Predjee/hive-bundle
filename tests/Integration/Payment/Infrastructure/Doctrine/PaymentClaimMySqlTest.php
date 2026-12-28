<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Payment\Infrastructure\Doctrine;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPayment;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;

/**
 * The webhook and the customer's return, two paid attempts and a double click at once.
 */
final class PaymentClaimMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUEST = __DIR__ . '/../../../../Support/Concurrency/claim-payment.php';

    private const string START = __DIR__ . '/../../../../Support/Concurrency/start-payment.php';

    private const string PAYMENT = '0192e7a0-0000-7000-8000-00000000f967';

    private Submission $submission;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $form = new Form('form')->rename('Paid form');
        $submission = new Submission($form, 'submission');
        $submission->recordAnswers([], SearchText::none(), AnswerKeys::none());
        $submission->price(1000, 'EUR');
        $submission->awaitPayment();
        $this->em->persist($form);
        $this->em->persist($submission);
        $this->submission = $submission;
        $this->em->flush();
    }

    public function testTheWebhookAndTheReturnCompleteThePaymentOnce(): void
    {
        $this->startedAttempt(self::PAYMENT, 'tr_1');

        $results = ParallelProcesses::run(self::REQUEST, [['tr_1'], ['tr_1']], ['told', 'quiet']);

        self::assertSame(['quiet', 'told'], $results);
        self::assertSame(['completed', null], $this->connection->fetchNumeric('SELECT status, follow_up FROM hive_submission_payment WHERE id = ?', [self::PAYMENT]));
    }

    public function testTwoAttemptsPaidAtOnceCompleteTheSubmissionOnce(): void
    {
        $this->startedAttempt(self::PAYMENT, 'tr_1');
        $this->startedAttempt(null, 'tr_2');

        $results = ParallelProcesses::run(self::REQUEST, [['tr_1'], ['tr_2']], ['told', 'quiet']);

        self::assertSame(['quiet', 'told'], $results);
        self::assertSame(['completed', 'completed'], $this->connection->fetchFirstColumn('SELECT status FROM hive_submission_payment'));
    }

    public function testADoubleClickOnPayMakesOneAttempt(): void
    {
        $results = ParallelProcesses::run(self::START, [[$this->submission->getUuid()], [$this->submission->getUuid()]], ['started', 'joined']);

        self::assertSame(['joined', 'started'], $results);
        self::assertSame(1, (int) $this->connection->fetchOne('SELECT COUNT(*) FROM hive_submission_payment'));
    }

    private function startedAttempt(?string $id, string $reference): void
    {
        $this->em->persist(new SubmissionPayment($this->submission, 1000, 'EUR', 'test', $id)->recordCheckout($reference));
        $this->em->flush();
    }
}
