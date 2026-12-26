<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Check;

use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Shared\Application\Check\CheckResult;
use Yiggle\Hive\Shared\Application\Check\SetupCheckInterface;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutFormKind;
use Yiggle\Hive\Shop\Application\Checkout\CheckoutQuestions;
use Yiggle\Hive\Shop\Domain\Model\DeliveryMethod;
use Yiggle\Hive\Shop\Domain\Repository\DeliveryMethodRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ShopFormsInterface;

/**
 * Whether goods can get to the customer.
 *
 * @internal
 */
final readonly class DeliveryMethodsCheck implements SetupCheckInterface
{
    private const string LABEL = 'Shop delivery';

    public function __construct(
        private DeliveryMethodRepositoryInterface $methods,
        private ShopFormsInterface $checkouts,
        private FormRepositoryInterface $forms,
    ) {
    }

    #[\Override]
    public function check(): array
    {
        if (! array_any($this->methods->all(), static fn (DeliveryMethod $method): bool => $method->isActive())) {
            return [CheckResult::warning(self::LABEL, 'No delivery method is on, so goods are sent for free: add one under Sales > Delivery.')];
        }
        $results = [];
        foreach ($this->checkouts->online(CheckoutFormKind::KEY) as $id => $checkout) {
            $form = $this->forms->findWithStructure($id);
            if ($form !== null && ! CheckoutQuestions::asksDelivery($form)) {
                $results[] = CheckResult::error(self::LABEL, \sprintf('The checkout "%s" does not ask how to deliver, so nobody can order goods: add a "Choice with price" field with "Options from" set to the delivery methods.', $checkout['title']));
            }
        }

        return $results === [] ? [CheckResult::ok(self::LABEL, 'A delivery method is on and every checkout asks for it.')] : $results;
    }
}
