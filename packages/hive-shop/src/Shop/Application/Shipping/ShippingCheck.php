<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;

/**
 * Whether the delivery methods can get their labels.
 *
 * @internal
 */
final readonly class ShippingCheck implements SetupCheckInterface
{
    private const string SUBJECT = 'Shipping labels';

    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
        private ShippingServices $services,
        private BusinessProfileInterface $business,
        #[Autowire(param: 'yiggle_hive.shop.practice_carrier')]
        private bool $practises,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        $used = array_values(array_filter($this->methods->all(), static fn (DeliveryMethod $method): bool => $method->isActive() && $method->getShipping() !== null));

        return [
            ...$this->practises ? [CheckResult::warning(self::SUBJECT, 'The practice carrier is on: its labels are no labels. Turn shop.practice_carrier off before you sell.')] : [],
            ...array_map(static fn (DeliveryMethod $method): CheckResult => CheckResult::error(self::SUBJECT, \sprintf('"%s" gets its labels from %s, which is not installed. Choose another under Sales > Delivery.', $method->getNames()->shownIn('en'), $method->getShipping()->service ?? '')), $this->withoutService($used)),
            ...$used !== [] && ! $this->knowsTheSender() ? [CheckResult::error(self::SUBJECT, 'The address of your business is not complete, so no label can be made. Fill it in under Hive settings > Business settings.')] : [],
        ];
    }

    /**
     * @param list<DeliveryMethod> $methods
     *
     * @return list<DeliveryMethod>
     */
    private function withoutService(array $methods): array
    {
        return array_values(array_filter($methods, fn (DeliveryMethod $method): bool => $this->services->named($method->getShipping()->service ?? '') === null));
    }

    private function knowsTheSender(): bool
    {
        $address = $this->business->address();

        return $address->street !== null && $address->postalCode !== null && $address->city !== null;
    }
}
