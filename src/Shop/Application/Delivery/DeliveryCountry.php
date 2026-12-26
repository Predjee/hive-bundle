<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Delivery;

use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\Business\BusinessProfileInterface;

/**
 * Where the goods go: the delivery address, else the billing address, else the shop's own country.
 *
 * @internal
 */
final readonly class DeliveryCountry
{
    public function __construct(
        private BusinessProfileInterface $business,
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
        return $this->business->country();
    }
}
