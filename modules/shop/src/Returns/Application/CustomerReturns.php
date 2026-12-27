<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\Application;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\Repository\ReturnSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Application\Customer\OrderLink;
use Yiggle\Hive\Shop\Application\Customer\OrderLinksInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\GoodsLeft;

/**
 * What a customer can do with an order on the site.
 *
 * @internal
 */
final readonly class CustomerReturns implements OrderLinksInterface
{
    public function __construct(
        private ReturnSettingsRepositoryInterface $settings,
        private ReturnRepositoryInterface $returns,
        private ReturnableGoods $goods,
        private ReturnPeriod $period,
        private ReturnLink $link,
        private TranslatorInterface $translator,
    ) {
    }

    public function areOffered(): bool
    {
        return $this->settings->get()->isOnSite();
    }

    /**
     * What they can still announce.
     *
     * @return list<GoodsLeft>
     */
    public function possible(OrderInterface $order): array
    {
        return $this->areOffered() && $this->period->isOpen($order) ? $this->goods->forCustomer($order) : [];
    }

    #[\Override]
    public function of(OrderInterface $order, string $locale): array
    {
        $submission = $order->getSubmission();

        return $this->possible($order) === [] && $this->returns->ofSubmission($submission->getUuid()) === [] ? [] : [
            new OrderLink($this->link->path($submission->getUuid(), $locale), $this->translator->trans('yiggle_hive.returns.link', [], 'yiggle_hive', $locale)),
        ];
    }
}
