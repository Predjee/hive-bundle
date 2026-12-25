<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Payment\Infrastructure\Sulu\Settings;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;
use Yiggle\Hive\Payment\Domain\Model\TransferOffer;
use Yiggle\Hive\Payment\Infrastructure\Sulu\Settings\TransferFields;

final class TransferFieldsTest extends TestCase
{
    public function testTheLimitIsKeptInTheFormsCurrency(): void
    {
        $settings = TransferFields::write(new PaymentSettings(currency: 'JPY'), [
            'businessTransfer' => true,
            'transferUpTo' => '5000',
        ]);

        self::assertEquals(new TransferOffer(true, false, 5000), $settings->getTransfer());
        self::assertSame('5000', TransferFields::read($settings)['transferUpTo']);
    }

    public function testMissingValuesKeepWhatIsStoredAndAnEmptyAmountTakesTheLimitAway(): void
    {
        $settings = new PaymentSettings()->withTransfer(new TransferOffer(true, true, 5000));

        self::assertEquals(new TransferOffer(true, true, 5000), TransferFields::write($settings, [])->getTransfer());
        self::assertEquals(new TransferOffer(true, true), TransferFields::write($settings, [
            'transferUpTo' => null,
        ])->getTransfer());
    }
}
