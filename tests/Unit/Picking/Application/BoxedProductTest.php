<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Picking\Application;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Picking\Application\Round\BoxedProduct;
use Yiggle\Hive\Picking\Domain\Model\PickOrder;
use Yiggle\Hive\Picking\Domain\Model\PickRound;
use Yiggle\Hive\Picking\Domain\PickedProduct;

final class BoxedProductTest extends TestCase
{
    public function testAPaidAndAFreeOneAreTakenTogether(): void
    {
        $round = new PickRound(null, new \DateTimeImmutable());
        $box = new PickOrder($round, 'order', 'AB-1', 1);
        $box->add('paid', new PickedProduct('mug', 'Mug', 'MUG'), 2, 1, "Emma\nNoah");
        $box->add('free', new PickedProduct('mug', 'Mug', 'MUG'), 1, 1, '0');
        $box->add('cap', new PickedProduct('cap', 'Cap', 'CAP'), 1);
        $other = new PickOrder($round, 'other', 'AB-2', 2);
        $other->add('mug', new PickedProduct('mug', 'Mug', 'MUG'), 1);

        self::assertSame(
            [[1, 'Mug', 3, "Emma\nNoah\n0"], [1, 'Cap', 1, null], [2, 'Mug', 1, null]],
            array_map(static fn (BoxedProduct $one): array => [$one->box, $one->label, $one->units, $one->text], BoxedProduct::of([...$box->goods(), ...$other->goods()])),
        );
    }
}
