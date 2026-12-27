<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Integration\Shop;

use Yiggle\Hive\Form\Domain\Model\Form;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Shop\Domain\Model\Fulfilment;
use Yiggle\Hive\Submission\Domain\Model\AnswerKeys;
use Yiggle\Hive\Submission\Domain\Model\SearchText;
use Yiggle\Hive\Submission\Domain\Model\Submission;
use Yiggle\Hive\Tests\Kernel\MySqlShopTestKernel;
use Yiggle\Hive\Tests\Support\Concurrency\MySqlConcurrencyTestCase;
use Yiggle\Hive\Tests\Support\Concurrency\ParallelProcesses;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

/**
 * Two people at one order: it goes out once.
 */
final class SendOrderMySqlTest extends MySqlConcurrencyTestCase
{
    private const string REQUESTS = __DIR__ . '/../../Support/Concurrency/';

    public function testAnOrderIsSentOnce(): void
    {
        $submission = new Submission(new Form('form')->rename('Checkout'), 'submission');
        $submission->recordAnswers([], SearchText::none(), AnswerKeys::none());
        $submission->complete();
        $order = InvoiceFixtures::order($submission);
        foreach ([$submission->getForm(), $submission, $order, new Fulfilment($order, $submission->getUuid())] as $record) {
            $this->em->persist($record);
        }
        $this->em->flush();

        self::assertSame(['refused', 'sent'], ParallelProcesses::run(self::REQUESTS . 'send-order.php', [[$order->getId()], [$order->getId()]], ['sent', 'refused']));
    }

    public function testABoxIsClosedOnce(): void
    {
        $round = $this->round();

        self::assertSame(['closed', 'refused'], $this->close($round, 'shop:1', 'shop:1'));
    }

    public function testTheRoundEndsWhoeverClosesTheLastBox(): void
    {
        $round = $this->round();

        self::assertSame(['closed', 'closed'], $this->close($round, 'shop:1', 'shop:2'));
        self::assertNotNull($this->connection->fetchOne('SELECT finished_at FROM hive_picking_rounds'));
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return MySqlShopTestKernel::class;
    }

    private function round(): PickRound
    {
        $round = new PickRound(null, new \DateTimeImmutable());
        $round->add('shop:1', 'ONE');
        $round->add('shop:2', 'TWO');
        $this->em->persist($round);
        $this->em->flush();

        return $round;
    }

    /**
     * @return list<string>
     */
    private function close(PickRound $round, string ...$orderIds): array
    {
        return ParallelProcesses::run(self::REQUESTS . 'pack-box.php', array_map(static fn (string $orderId): array => [$round->getId(), $orderId], array_values($orderIds)), ['closed', 'refused']);
    }
}
