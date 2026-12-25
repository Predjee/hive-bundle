<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\Shop\BusinessDetails;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;

/**
 * Where the goods go: the delivery address, else the billing address, else the shop's own country.
 *
 * @internal
 */
final readonly class DeliveryCountry
{
    public function __construct(
        private ShopSettingsRepositoryInterface $settings,
    ) {
    }

    /**
     * @param array<string, mixed> $answers per step uuid
     */
    public function of(FormInterface $form, array $answers): string
    {
        $roles = RoleAnswers::of($form, $answers);

        return $roles->text(FieldRole::DeliveryCountry, 2) ?? $roles->text(FieldRole::BillingCountry, 2) ?? $this->own();
    }

    public function own(): string
    {
        return $this->settings->find()?->business()->country() ?? BusinessDetails::DEFAULT_COUNTRY;
    }
}
