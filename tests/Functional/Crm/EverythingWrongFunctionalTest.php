<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Crm;

use Yiggle\Hive\Tests\Kernel\AccountTestKernel;
use Yiggle\Hive\Tests\Support\Shared\DoesEverythingWrong;

final class EverythingWrongFunctionalTest extends CrmFunctionalTestCase
{
    use DoesEverythingWrong;

    /**
     * Contacts and the account of a customer.
     */
    #[\Override]
    protected static function getKernelClass(): string
    {
        return AccountTestKernel::class;
    }

    public function testNobodyGetsAnErrorPage(): void
    {
        $this->checkout();
        $this->place();
        $this->pay('Paid');
        $order = $this->onlyOrder();

        self::assertSame([], $this->doEverythingWrong([$this->shirt->getId(), $this->shirt->getVariants()[0]->getId(), $order->getSubmission()->getUuid(), 'checkout', '1']));
    }
}
