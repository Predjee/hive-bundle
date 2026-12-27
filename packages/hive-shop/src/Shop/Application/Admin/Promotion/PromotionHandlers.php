<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Yiggle\Hive\Shop\Application\Price\CoveredPages;
use Yiggle\Hive\Shop\Domain\Model\Promotion;
use Yiggle\Hive\Shop\Domain\Repository\PromotionRepositoryInterface;

/**
 * @internal
 */
final readonly class PromotionHandlers
{
    public function __construct(
        private PromotionRepositoryInterface $promotions,
        private PromotionMapper $mapper,
        private CoveredPages $pages,
    ) {
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function create(CreatePromotionMessage $message): Promotion
    {
        $promotion = $this->mapper->create($message->input, $message->locale);
        $this->promotions->add($promotion);
        $this->pages->tell($promotion);

        return $promotion;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function modify(ModifyPromotionMessage $message): Promotion
    {
        $promotion = $this->get($message->id);
        $this->pages->tell($promotion);
        $this->mapper->apply($promotion, $message->input, $message->locale);
        $this->pages->tell($promotion);

        return $promotion;
    }

    #[AsMessageHandler(bus: 'sulu_message_bus')]
    public function remove(RemovePromotionMessage $message): void
    {
        $promotion = $this->get($message->id);
        $this->pages->tell($promotion);
        $this->promotions->remove($promotion);
    }

    private function get(string $id): Promotion
    {
        return $this->promotions->get($id) ?? throw PromotionNotFound::of($id);
    }
}
