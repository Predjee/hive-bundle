<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Application\Admin;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Application\OfflinePayment\UnpaidOfflineOrdersInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentStatusSubmissionListColumn;
use Yiggle\Hive\Payment\Application\Export\LatestPaymentStatusesInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

final class PaymentStatusSubmissionListColumnTest extends TestCase
{
    public function testEverySubmissionOfThePageGetsTheStateOfItsLatestPaymentInOneLookup(): void
    {
        $payments = $this->createMock(LatestPaymentStatusesInterface::class);
        $payments->expects(self::once())->method('latestStatusesOf')->with(['paid', 'free'])
            ->willReturn([
                'paid' => PaymentStatus::Completed,
            ]);

        $columns = new PaymentStatusSubmissionListColumn($payments, $this->unpaid([]))->columns([$this->submission('paid'), $this->submission('free')], 'en');

        self::assertSame([
            'paid' => [
                'paymentStatus' => 'completed',
            ],
            'free' => [
                'paymentStatus' => null,
            ],
        ], $columns);
    }

    public function testAnEmptyPageNeedsNoLookup(): void
    {
        $payments = $this->createMock(LatestPaymentStatusesInterface::class);
        $payments->expects(self::never())->method('latestStatusesOf');

        self::assertSame([], new PaymentStatusSubmissionListColumn($payments, $this->unpaid([]))->columns([], 'en'));
    }

    public function testAnOrderPaidByHandIsOpenWhileItsMoneyIsOut(): void
    {
        $payments = $this->createStub(LatestPaymentStatusesInterface::class);
        $payments->method('latestStatusesOf')->willReturn([
            'online' => PaymentStatus::Completed,
        ]);
        $unpaid = $this->createMock(UnpaidOfflineOrdersInterface::class);
        $unpaid->expects(self::once())->method('unpaidAmong')->with(['invoiced', 'paid-by-hand'])->willReturn(['invoiced']);

        $columns = new PaymentStatusSubmissionListColumn($payments, $unpaid)->columns([$this->submission('online'), $this->submission('invoiced'), $this->submission('paid-by-hand')], 'en');

        self::assertSame(['completed', 'open', null], array_column(array_values($columns), 'paymentStatus'));
    }

    /**
     * @param list<string> $uuids
     */
    private function unpaid(array $uuids): UnpaidOfflineOrdersInterface
    {
        $unpaid = $this->createStub(UnpaidOfflineOrdersInterface::class);
        $unpaid->method('unpaidAmong')->willReturn($uuids);

        return $unpaid;
    }

    private function submission(string $uuid): SubmissionInterface
    {
        $submission = $this->createStub(SubmissionInterface::class);
        $submission->method('getUuid')->willReturn($uuid);

        return $submission;
    }
}
