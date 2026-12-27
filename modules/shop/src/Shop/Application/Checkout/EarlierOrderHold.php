<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Shop\Application\Stock\ShopAvailability;
use Yiggle\Hive\Shop\Domain\Repository\CartRepositoryInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;

/**
 * A visitor who orders again frees what their earlier, unpaid order from the same cart holds, so their own hold never
 * makes the last unit sold out. When that order is paid after all, it still gets its units.
 *
 * @internal
 */
final readonly class EarlierOrderHold implements SubmittedDataProcessorInterface
{
    public function __construct(
        private CurrentCartInterface $current,
        private CartRepositoryInterface $carts,
        private ShopAvailability $availability,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        $token = $form->getKind() === CheckoutFormKind::KEY ? $this->current->token() : null;
        $earlier = $token === null ? null : $this->carts->find($token)?->getOrderedWith();
        if ($earlier !== null) {
            $this->availability->releaseHold($earlier);
        }

        return $submittedData;
    }
}
