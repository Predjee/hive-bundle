<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\GiftCard\MessageHandler;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\GiftCard\GiftCardIssuer;
use Yiggle\Hive\Shop\Application\GiftCard\GiftCardLines;
use Yiggle\Hive\Shop\Application\GiftCard\Message\IssueGiftCards;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
#[AsMessageHandler]
final readonly class IssueGiftCardsHandler
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private GiftCardLines $lines,
        private GiftCardIssuer $cards,
    ) {
    }

    public function __invoke(IssueGiftCards $message): void
    {
        $submission = $this->submissions->findByUuid($message->submissionUuid);
        $order = $submission === null ? null : $this->orders->findBySubmission($submission);
        if ($order !== null) {
            $this->cards->issue($order, $this->lines->of($order));
        }
    }
}
