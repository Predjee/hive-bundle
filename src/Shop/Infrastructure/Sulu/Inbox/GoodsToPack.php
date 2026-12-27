<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Application\Fulfilment\PackedItem;
use Yiggle\Hive\Submission\Application\Admin\SubmissionDetailSection;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * What goes in the parcel of an order, and the packing slip that goes with it.
 *
 * @internal
 */
final readonly class GoodsToPack
{
    private const string ROUTE = 'hive_shop_packing_slip';

    public function __construct(
        private OrderedGoods $goods,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    public function sections(SubmissionInterface $submission, OrderInterface $order, string $locale): array
    {
        return [SubmissionDetailSection::goods(array_map(static fn (PackedItem $item): array => [
            'quantity' => $item->quantity,
            'label' => $item->label,
            'number' => $item->articleNumber,
            'text' => $item->customerText,
            'contents' => $item->contents,
        ], PackedItem::of($this->goods->linesOf($order)))), SubmissionDetailSection::documents([[
            'label' => $this->translator->trans('yiggle_hive.shop.orders.packing_slip', [], 'admin', $locale),
            'href' => $this->urls->generate(self::ROUTE, [
                'uuid' => $submission->getUuid(),
            ]),
        ]])];
    }
}
