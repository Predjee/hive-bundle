<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Checkout;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shop\Application\Delivery\ChosenDelivery;
use Yiggle\Hive\Shop\Application\Delivery\DeliveryCountry;
use Yiggle\Hive\Shop\Application\Delivery\GoodsToSend;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;

/**
 * Goods are only ordered with a way to get them to the customer. A shop without delivery methods sends for free.
 *
 * @internal
 */
final readonly class DeliveryCheck implements SubmittedDataProcessorInterface
{
    public const string NOT_THERE = 'yiggle_hive.shop.checkout.not_delivered_there';

    public function __construct(
        private GoodsToSend $goods,
        private ChosenDelivery $chosen,
        private DeliveryCountry $country,
        private DeliveryMethodRepositoryInterface $methods,
        private FormLocaleInterface $locale,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        if ($form->getKind() !== CheckoutFormKind::KEY || ! array_any($this->methods->all(), static fn (DeliveryMethod $method): bool => $method->isActive())) {
            return $submittedData;
        }
        $goods = $this->goods->inCart($this->locale->of($form));
        if ($goods === null || ! $goods['exist']) {
            return $submittedData;
        }
        $method = $this->chosen->in($form, $submittedData);
        $goesNowhere = $method?->getShipping()?->toPickupPoint === true && ChosenDelivery::choiceIn($form, $submittedData)?->pickupPoint === null;
        if ($method === null || $goesNowhere || ! $method->isActive() || $method->costTo($this->country->of($form, $submittedData), $goods['minor'], $goods['grams']) === null) {
            throw new SubmittedDataRejected(self::NOT_THERE);
        }

        return $submittedData;
    }
}
