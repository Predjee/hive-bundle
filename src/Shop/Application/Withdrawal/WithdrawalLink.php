<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Withdrawal;

use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shop\Application\Fulfilment\OrderedGoods;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Where the customer of an order withdraws from it.
 *
 * @internal
 */
final readonly class WithdrawalLink
{
    public const string ROUTE = 'hive_shop_withdrawal';

    public function __construct(
        private ShopFormsInterface $forms,
        private OrderRepositoryInterface $orders,
        private OrderedGoods $goods,
        private UrlGeneratorInterface $urls,
        private WithdrawalCountries $countries,
    ) {
    }

    /**
     * @return string|null null when there is nothing to withdraw from here
     */
    public function of(SubmissionInterface $submission, string $locale): ?string
    {
        $order = $this->orders->findBySubmission($submission);
        if ($order === null || ! $this->countries->includes($order->getCustomer()->country) || ! $this->goods->hasItems($order) || $this->forms->idFor(WithdrawalFormKind::KEY, $locale) === null) {
            return null;
        }
        try {
            return $this->urls->generate(self::ROUTE, [
                '_locale' => $locale,
            ], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (RouteNotFoundException) {
            return null;
        }
    }
}
