<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Order;

use Symfony\Component\Intl\Countries;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\DeliveryAddress;

/**
 * Empty unless the customer saw and answered the questions for another address.
 *
 * @internal
 */
final readonly class DeliveryAddressReader
{
    /**
     * @param array<string, mixed> $visibleData answers keyed by step uuid, hidden fields already removed
     */
    public function read(FormInterface $form, array $visibleData): DeliveryAddress
    {
        $answers = RoleAnswers::of($form, $visibleData);
        $country = $answers->text(FieldRole::DeliveryCountry, 2);
        $address = new DeliveryAddress(
            name: $answers->text(FieldRole::DeliveryName, DeliveryAddress::MAX_NAME_LENGTH),
            street: $answers->text(FieldRole::DeliveryStreet, DeliveryAddress::MAX_STREET_LENGTH),
            postalCode: $answers->text(FieldRole::DeliveryPostalCode, DeliveryAddress::MAX_POSTAL_CODE_LENGTH),
            city: $answers->text(FieldRole::DeliveryCity, DeliveryAddress::MAX_CITY_LENGTH),
            country: $country !== null && Countries::exists($country) ? $country : null,
        );

        return $address->isEmpty() ? new DeliveryAddress() : $address;
    }
}
