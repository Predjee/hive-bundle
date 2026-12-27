<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Review;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Catalog\Application\Website\OfferChangesInterface;
use Yiggle\Hive\Shop\Domain\Model\Review;
use Yiggle\Hive\Shop\Domain\Repository\ReviewRepositoryInterface;
use Yiggle\Hive\Shop\Domain\ReviewState;

/**
 * A change shows on the product's page at once.
 *
 * @internal
 */
final readonly class ReviewHandlers
{
    public function __construct(
        private ReviewRepositoryInterface $reviews,
        private OfferChangesInterface $changes,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function modify(ModifyReviewMessage $message): Review
    {
        $review = $this->get($message->id);
        $review->moveTo(ReviewState::tryFrom($message->input->state ?? '') ?? $review->getState());
        if ($message->input->answer !== null) {
            $review->replyWith($message->input->answer);
        }
        $this->reviews->flush();
        $this->changes->changed($review->getProductId());

        return $review;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemoveReviewMessage $message): void
    {
        $review = $this->get($message->id);
        $this->reviews->remove($review);
        $this->reviews->flush();
        $this->changes->changed($review->getProductId());
    }

    private function get(string $id): Review
    {
        return $this->reviews->get($id) ?? throw ReviewNotFound::of($id);
    }
}
