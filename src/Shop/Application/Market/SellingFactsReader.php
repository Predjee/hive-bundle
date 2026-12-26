<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Market;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Ordering\Domain\Model\Buyers;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutQuestions;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalCountries;
use Yiggle\Hive\Shop\Application\Withdrawal\WithdrawalFormKind;
use Yiggle\Hive\Shop\Domain\DeliveryRate;
use Yiggle\Hive\Shop\Domain\DeliveryWay;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;
use Yiggle\Hive\Tax\Domain\Model\SalesRegion;

/**
 * @internal
 */
final readonly class SellingFactsReader
{
    public function __construct(
        private BusinessProfileInterface $business,
        private DeliveryMethodRepositoryInterface $delivery,
        private ShopFormsInterface $shopForms,
        private FormRepositoryInterface $forms,
        private WithdrawalCountries $withdrawal,
        #[Autowire(param: 'yiggle_hive.shop.lowest_price_days')]
        private int $lowestPriceDays,
    ) {
    }

    /**
     * Null while the shop cannot sell yet: no business settings or no checkout online.
     */
    public function read(): ?SellingFacts
    {
        $checkouts = array_keys($this->shopForms->online(CheckoutFormKind::KEY));
        if (! $this->business->isSetUp() || $checkouts === []) {
            return null;
        }

        $countries = $this->countries($this->business->country(), $this->business->salesRegion());

        return new SellingFacts(
            $countries,
            $this->business->buyers() !== Buyers::Businesses,
            $this->shopForms->online(WithdrawalFormKind::KEY) === [] ? [] : array_values(array_filter($countries, $this->withdrawal->includes(...))),
            array_all($checkouts, $this->mailsDocuments(...)),
            $this->lowestPriceDays,
        );
    }

    /**
     * @return list<string>
     */
    private function countries(string $home, SalesRegion $region): array
    {
        if ($region !== SalesRegion::Abroad) {
            return [$home];
        }
        $rates = array_merge([], ...array_map(static fn (DeliveryMethod $method): array => $method->getRates(), array_filter($this->delivery->all(), static fn (DeliveryMethod $method): bool => $method->isActive() && $method->getWay() === DeliveryWay::Send)));
        // Without a rate goods are sent for free anywhere, as to every country no rate names.
        if ($rates === [] || array_any($rates, static fn (DeliveryRate $rate): bool => $rate->countries === [])) {
            return array_values(Countries::getCountryCodes());
        }

        return array_values(array_unique([$home, ...array_merge(...array_map(static fn (DeliveryRate $rate): array => $rate->countries, $rates))]));
    }

    private function mailsDocuments(string $formId): bool
    {
        $form = $this->forms->findByUuid($formId);

        return $form !== null && CheckoutQuestions::mailsDocuments($form);
    }
}
