<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Infrastructure\Sulu;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptLine;
use Yiggle\Hive\Ordering\Application\OfflinePayment\AwaitedPayment;
use Yiggle\Hive\Ordering\Application\OfflinePayment\OfflinePayments;
use Yiggle\Hive\Ordering\Application\Order\OrderReceipt;
use Yiggle\Hive\Ordering\Application\Refund\OrderRefunds;
use Yiggle\Hive\Ordering\Application\Refund\RefundableLines;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentStatus;
use Yiggle\Hive\Payment\Domain\Model\SubmissionPaymentInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Shared\Application\Tax\TaxRowLabels;
use Yiggle\Hive\Shared\Domain\Tax\TaxBreakdownRow;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;

/**
 * Built from the stored order lines, so a later price change never alters it.
 *
 * @phpstan-import-type RefundRow from RefundableLines
 * @internal
 */
final readonly class PaymentMoneySection
{
    private const string DOMAIN = 'admin';

    private const string WEBSITE_DOMAIN = 'yiggle_hive';

    private TaxRowLabels $labels;

    private MoneySectionActions $actions;

    public function __construct(
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
        private ?OrderRefunds $orderRefunds = null,
        private ?RefundableLines $refundableLines = null,
        ?FormAccessInterface $formAccess = null,
        private ?OfflinePayments $offlinePayments = null,
    ) {
        $this->labels = new TaxRowLabels($translator, $money);
        $this->actions = new MoneySectionActions($translator, $orderRefunds, $formAccess, $offlinePayments);
    }

    public function of(OrderInterface $order, ?SubmissionPaymentInterface $payment, int $refundedMinor, string $locale): SubmissionDetailSection
    {
        $receipt = OrderReceipt::of($order);
        $currency = $order->getCurrency();
        $format = fn (int $cents): string => $this->money->format($cents, $currency, $locale);
        $rows = array_column($this->refundableLines?->rows($order) ?? [], null, 'position');
        [$lines, $discounts] = $this->lines($receipt, $rows, self::positions($order), $format, $locale);
        $vat = array_map(fn (TaxBreakdownRow $row): array => [
            'label' => $this->labels->label($row, $locale),
            'amount' => $format($row->taxMinor),
        ], $receipt->getVatBreakdown());

        $section = SubmissionDetailSection::money([
            'status' => $this->status($order, $payment),
            'lines' => $lines,
            'discounts' => $discounts,
            'subtotal' => $vat === [] ? null : $format($receipt->getSubtotalMinor()),
            'subtotalLabel' => $this->translator->trans('yiggle_hive.form.receipt.subtotal', [
                '%name%' => $this->translator->trans('yiggle_hive.tax.in_sentence.' . $receipt->getTaxName(), [], self::WEBSITE_DOMAIN, $locale),
            ], self::WEBSITE_DOMAIN, $locale),
            'vat' => $vat,
            'total' => $format($receipt->getTotalMinor()),
            'note' => $receipt->notesReverseCharge() ? $this->translator->trans('yiggle_hive.form.order_summary.reverse_charge_note', [], self::WEBSITE_DOMAIN, $locale) : null,
            'method' => $this->method($order, $payment, $locale),
            'refunded' => $refundedMinor > 0 ? $format($refundedMinor) : null,
            'refundHint' => $this->hasMoneyLeft($order, $rows) && ! $this->canRefund($order) ? $this->trans('refund_elsewhere', [], $locale) : null,
        ]);

        return $section->withActions(...$this->actions->of($order, $locale));
    }

    /**
     * OrderReceipt builds one receipt line per position, in position order.
     *
     * @return list<int>
     */
    private static function positions(OrderInterface $order): array
    {
        $positions = array_values(array_unique(array_map(static fn (OrderLineInterface $line): int => $line->getPosition(), $order->getLines())));
        sort($positions);

        return $positions;
    }

    private function status(OrderInterface $order, ?SubmissionPaymentInterface $payment): ?string
    {
        if ($payment !== null) {
            return $payment->getStatus()->value;
        }

        return $this->offlinePayments?->canReceive($order) === true ? PaymentStatus::Open->value : null;
    }

    private function method(OrderInterface $order, ?SubmissionPaymentInterface $payment, string $locale): ?string
    {
        if ($payment !== null) {
            return $this->trans('paid_via', [
                '%provider%' => $this->providerName($payment->getProvider(), $locale),
            ], $locale);
        }
        $awaited = $this->offlinePayments?->awaited($order);
        if ($awaited !== null) {
            return $this->awaitedText($awaited, $locale);
        }
        $paidAt = $order->getPaidAt();
        if ($paidAt === null || $this->offlinePayments?->isOffline($order) !== true) {
            return null;
        }

        return $this->trans('paid_offline', [
            '%date%' => \IntlDateFormatter::formatObject($paidAt, [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale),
        ], $locale);
    }

    private function awaitedText(AwaitedPayment $awaited, string $locale): string
    {
        $amount = $this->money->format($awaited->open->minor, $awaited->open->currency, $locale);
        if ($awaited->dueDate === null) {
            return $this->trans('awaited', [
                '%amount%' => $amount,
            ], $locale);
        }

        return $this->trans('awaited_by', [
            '%amount%' => $amount,
            '%date%' => \IntlDateFormatter::formatObject($awaited->dueDate, [\IntlDateFormatter::LONG, \IntlDateFormatter::NONE], $locale),
        ], $locale);
    }

    /**
     * @param array<int, RefundRow> $rows refund rows by order line position
     * @param list<int> $positions the order line position of each receipt line
     * @param \Closure(int): string $format
     * @return array{list<array{label: string, quantity: int, unitPrice: string|null, amount: string, refunded: string|null}>, list<array{label: string, amount: string}>}
     */
    private function lines(ReceiptInterface $receipt, array $rows, array $positions, \Closure $format, string $locale): array
    {
        $lines = [];
        $discounts = [];
        foreach ($receipt->getLines() as $index => $line) {
            if ($line->isDiscount()) {
                $discounts[] = [
                    'label' => $this->lineLabel($line),
                    'amount' => $format($line->amountMinor),
                ];
                continue;
            }
            $lines[] = [
                'label' => $this->lineLabel($line),
                'quantity' => $line->quantity,
                'unitPrice' => $line->quantity > 1 ? $format($line->unitPriceMinor()) : null,
                'amount' => $format($line->amountMinor),
                'refunded' => $this->refundedText($rows[$positions[$index] ?? -1] ?? null, $locale),
            ];
        }

        return [$lines, $discounts];
    }

    /**
     * @param RefundRow|null $row
     */
    private function refundedText(?array $row, string $locale): ?string
    {
        if ($row === null || $row['refunded'] === 0) {
            return null;
        }

        return $row['refunded'] === $row['quantity'] && $row['quantity'] === 1
            ? $this->trans('line_refunded', [], $locale)
            : $this->trans('line_refunded_count', [
                '%refunded%' => $row['refunded'],
                '%quantity%' => $row['quantity'],
            ], $locale);
    }

    /**
     * @param array<int, RefundRow> $rows
     */
    private function hasMoneyLeft(OrderInterface $order, array $rows): bool
    {
        return $order->getState()->hasRefundableMoney() && array_any($rows, static fn (array $row): bool => $row['left'] > 0);
    }

    private function canRefund(OrderInterface $order): bool
    {
        return $this->orderRefunds?->canRefund($order) ?? false;
    }

    private function lineLabel(ReceiptLine $line): string
    {
        return trim(($line->itemTitle !== null ? $line->itemTitle . ' – ' : '') . $line->label . ($line->description !== null ? ': ' . $line->description : ''));
    }

    private function providerName(string $alias, string $locale): string
    {
        $key = 'yiggle_hive.commerce.payment_provider.' . $alias;
        $name = $this->translator->trans($key, [], self::DOMAIN, $locale);

        return $name === $key ? ucfirst($alias) : $name;
    }

    /**
     * @param array<string, int|string> $parameters
     */
    private function trans(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans('yiggle_hive.submission.inbox.detail.' . $key, $parameters, self::DOMAIN, $locale);
    }
}
