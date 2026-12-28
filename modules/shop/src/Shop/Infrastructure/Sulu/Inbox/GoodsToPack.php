<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Sulu\Inbox;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\FulfilmentRemarkInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\PackedItem;
use Yiggle\Hive\Shop\Application\Fulfilment\Parcels;
use Yiggle\Hive\Submission\Application\Admin\NoticeTone;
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

    /**
     * @param iterable<FulfilmentRemarkInterface> $remarks
     */
    public function __construct(
        private Parcels $parcels,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        #[AutowireIterator(FulfilmentRemarkInterface::class)]
        private iterable $remarks = [],
    ) {
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    public function sections(SubmissionInterface $submission, OrderInterface $order, string $locale): array
    {
        $left = $this->parcels->left($order);

        return [...$left === [] ? [] : $this->remarks($order, $locale), SubmissionDetailSection::goods(array_map(static fn (PackedItem $item): array => [
            'quantity' => $item->quantity,
            'label' => $item->label,
            'number' => $item->articleNumber,
            'text' => $item->customerText,
            'contents' => $item->contents,
        ], $this->parcels->toPack($order)), $left !== [] && $this->parcels->of($order) !== []), SubmissionDetailSection::documents([[
            'label' => $this->translator->trans('yiggle_hive.shop.orders.packing_slip', [], 'admin', $locale),
            'href' => $this->urls->generate(self::ROUTE, [
                'uuid' => $submission->getUuid(),
            ]),
        ]])];
    }

    /**
     * @return list<SubmissionDetailSection>
     */
    private function remarks(OrderInterface $order, string $locale): array
    {
        $remarks = array_map(static fn (FulfilmentRemarkInterface $source): ?string => $source->remarkOn($order->getId(), $locale), [...$this->remarks]);

        return array_map(static fn (string $remark): SubmissionDetailSection => SubmissionDetailSection::notice(NoticeTone::Pending, $remark), array_values(array_filter($remarks)));
    }
}
