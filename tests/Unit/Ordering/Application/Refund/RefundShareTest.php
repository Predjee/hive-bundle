<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Ordering\Application\Refund;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Ordering\Application\Refund\RefundShare;

final class RefundShareTest extends TestCase
{
    #[TestWith([1500, 0, 1000, 1000])]
    #[TestWith([1500, 1000, 1000, 500])]
    #[TestWith([1500, 2000, 500, 0])]
    #[TestWith([0, 0, 2500, 0])]
    #[TestWith([2500, 0, 2500, 2500])]
    public function testWhatWasPaidOnlineGoesBackFirst(int $paid, int $before, int $refunded, int $share): void
    {
        self::assertSame($share, RefundShare::upTo($paid, $before, $refunded));
    }
}
