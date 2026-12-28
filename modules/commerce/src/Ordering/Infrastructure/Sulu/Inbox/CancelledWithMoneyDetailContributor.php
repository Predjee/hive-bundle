<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Infrastructure\Sulu\Inbox;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Application\Refund\RefundCalculator;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Ordering\Domain\Repository\RefundRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Application\Admin\SubmissionSectionsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Cancelling pays nothing back by itself, so an order whose money stayed says so.
 *
 * @internal
 */
final readonly class CancelledWithMoneyDetailContributor implements SubmissionSectionsInterface
{
    public function __construct(
        private OrderRepositoryInterface $orders,
        private RefundRepositoryInterface $refunds,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function sections(SubmissionInterface $submission, string $locale): array
    {
        $order = $submission->getStatus() === SubmissionStatus::Cancelled ? $this->orders->findBySubmission($submission) : null;
        if ($order === null) {
            return [];
        }
        // By transfer, a part of the money may be in without the order being paid.
        $left = $order->getState()->hasRefundableMoney() ? RefundCalculator::leftMinor($order, $this->refunds->forOrder($order)) : -$order->getOpenAmount()->minor;

        return $left <= 0 ? [] : [SubmissionDetailSection::notice(NoticeTone::Pending, $this->translator->trans('yiggle_hive.commerce.cancelled_with_money', [
            '%amount%' => $this->money->format($left, $order->getCurrency(), $locale),
        ], 'admin', $locale))];
    }
}
