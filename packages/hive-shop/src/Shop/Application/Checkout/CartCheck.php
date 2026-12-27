<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Psr\Log\LoggerInterface;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\OrderLinesInterface;
use Yiggle\Hive\Ordering\Application\OrderLine\SourceLine;
use Yiggle\Hive\Shop\Application\Cart\CartReader;
use Yiggle\Hive\Shop\Application\Cart\CartView;
use Yiggle\Hive\Shop\Application\Cart\CurrentCartInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;

/**
 * The last look at the cart before the order is stored: nothing is ordered that differs from what the visitor saw.
 *
 * @internal
 */
final readonly class CartCheck implements SubmittedDataProcessorInterface
{
    public const string EMPTY = 'yiggle_hive.shop.checkout.empty';

    public const string CHANGED = 'yiggle_hive.shop.checkout.changed';

    public const string TOO_LARGE = 'yiggle_hive.shop.checkout.too_large';

    /**
     * In cents: what the amount columns of an order hold, with room for tax and delivery.
     */
    public const int MAX_TOTAL = 1_000_000_000;

    public const string BROKEN = 'yiggle_hive.shop.checkout.broken';

    public function __construct(
        private CurrentCartInterface $current,
        private CartReader $carts,
        private OrderLinesInterface $lines,
        private FormLocaleInterface $locale,
        private FormPaymentProfileInterface $payments,
        private LoggerInterface $logger,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        if ($form->getKind() !== CheckoutFormKind::KEY) {
            return $submittedData;
        }
        $cart = $this->carts->of($this->current->token(), $this->current->locale() ?? $this->locale->of($form));
        if ($cart->lines === []) {
            throw new SubmittedDataRejected(self::EMPTY);
        }
        if (! $cart->isReady()) {
            throw new SubmittedDataRejected(self::CHANGED);
        }
        if ($cart->total()->minor > self::MAX_TOTAL) {
            throw new SubmittedDataRejected(self::TOO_LARGE);
        }
        $this->assertAllOrdered($form, $cart);

        return $submittedData;
    }

    /**
     * A source that fails adds no lines, which must never become an order without the products.
     */
    private function assertAllOrdered(FormInterface $form, CartView $cart): void
    {
        $lines = $this->lines->linesFor($form, $this->payments->currency($form))[CartLineSource::KEY] ?? [];
        if (array_sum(array_map(static fn (SourceLine $line): int => $line->quantity, $lines)) === $cart->units()) {
            return;
        }
        $this->logger->error('Yiggle Hive: the checkout "{form}" cannot order the cart. Its currency has to be the shop\'s, see yiggle:hive:check.', [
            'form' => $form->getUuid(),
        ]);

        throw new SubmittedDataRejected(self::BROKEN);
    }
}
