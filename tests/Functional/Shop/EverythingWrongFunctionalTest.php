<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use Yiggle\Hive\Tests\Kernel\PickingTestKernel;
use Yiggle\Hive\Tests\Support\Shared\DoesEverythingWrong;

final class EverythingWrongFunctionalTest extends ShopFunctionalTestCase
{
    use DoesEverythingWrong;
    use OrdersThroughTheCheckout;

    #[\Override]
    protected static function getKernelClass(): string
    {
        return PickingTestKernel::class;
    }

    public function testNobodyGetsAnErrorPage(): void
    {
        $this->checkout();
        $this->fillCart(1);
        $this->toCheckout();
        $this->customer();
        $this->order();
        $this->pay('Paid');
        $order = $this->onlyOrder();

        self::assertSame([], $this->doEverythingWrong([$this->shirt->getId(), $this->small, $order->getSubmission()->getUuid(), 'checkout']));
    }
}
