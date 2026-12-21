<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceDeliveryStatus;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceIdentifier;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceReceipt;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceRoute;
use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceStatusUpdate;
use Yiggle\Hive\Invoicing\Domain\Model\EInvoiceDelivery;

final class EInvoiceDeliveryTest extends TestCase
{
    public function testATemporaryFailureIsTriedAgainUntilTheAttemptsRunOut(): void
    {
        $delivery = EInvoiceDelivery::queue('invoice-1', new \DateTimeImmutable());

        for ($attempt = 1; $attempt < EInvoiceDelivery::MAX_ATTEMPTS; ++$attempt) {
            self::assertTrue($delivery->attemptFailed('timeout', new \DateTimeImmutable()));
            self::assertTrue($delivery->isPending());
        }

        self::assertFalse($delivery->attemptFailed('timeout', new \DateTimeImmutable()));
        self::assertSame(EInvoiceDeliveryStatus::Failed, $delivery->status());
        self::assertSame('timeout', $delivery->lastError());
    }

    public function testASentDeliveryMovesOnUntilItSettlesAndThenKeepsItsStatus(): void
    {
        $delivery = EInvoiceDelivery::queue('invoice-1', new \DateTimeImmutable());
        $delivery->sent(new EInvoiceRoute('peppol', EInvoiceIdentifier::of('0106', '30123456')), new EInvoiceReceipt('doc_1'), new \DateTimeImmutable());

        $delivery->update(new EInvoiceStatusUpdate('doc_1', EInvoiceDeliveryStatus::Delivered), new \DateTimeImmutable());
        $delivery->update(new EInvoiceStatusUpdate('doc_1', EInvoiceDeliveryStatus::Failed, 'late'), new \DateTimeImmutable());

        self::assertSame(EInvoiceDeliveryStatus::Delivered, $delivery->status());
        self::assertSame(['peppol', '0106:30123456', 'doc_1'], [$delivery->channel(), $delivery->recipient(), $delivery->messageId()]);
        self::assertFalse($delivery->isPending());
    }

    public function testARouteFoundAtIssueKeepsTheEInvoiceOutOfTheMail(): void
    {
        $delivery = EInvoiceDelivery::queue('invoice-1', new \DateTimeImmutable());
        $delivery->routed(new EInvoiceRoute('peppol', EInvoiceIdentifier::of('0106', '30123456')), new \DateTimeImmutable());

        self::assertFalse($delivery->fallBackToMail());
        self::assertFalse($delivery->isByMail());
        self::assertTrue($delivery->isPending());
        self::assertSame('0106:30123456', $delivery->route()?->recipient->toString());
    }

    public function testABuyerNoNetworkReachesGetsTheEInvoiceByMailOnce(): void
    {
        $delivery = EInvoiceDelivery::queue('invoice-1', new \DateTimeImmutable());
        self::assertNull($delivery->route());
        $delivery->notReached(null, new \DateTimeImmutable());

        self::assertTrue($delivery->fallBackToMail());
        self::assertFalse($delivery->fallBackToMail());
        self::assertTrue($delivery->isByMail());
    }

    public function testARefusalAfterSendingFallsBackToMail(): void
    {
        $delivery = EInvoiceDelivery::queue('invoice-1', new \DateTimeImmutable());
        $delivery->sent(new EInvoiceRoute('peppol', EInvoiceIdentifier::of('0106', '30123456')), new EInvoiceReceipt('doc_1'), new \DateTimeImmutable());
        self::assertFalse($delivery->fallBackToMail());

        $delivery->update(new EInvoiceStatusUpdate('doc_1', EInvoiceDeliveryStatus::Failed, 'rejected'), new \DateTimeImmutable());

        self::assertTrue($delivery->fallBackToMail());
    }
}
