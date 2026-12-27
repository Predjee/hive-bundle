<?php

declare(strict_types=1);

namespace Yiggle\Hive\Account\Application\Customer;

use Yiggle\Hive\Crm\Application\Linking\ContactSubmissionsInterface;
use Yiggle\Hive\Crm\Application\People\PersonDetails;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\FieldType\RoleAnswers;
use Yiggle\Hive\Submission\Application\Answers\AnswersByRoleInterface;

/**
 * The name and address of a customer: what they saved, and until they do what they gave with their last order.
 *
 * @internal
 */
final readonly class CustomerDetails
{
    public function __construct(
        private ContactSubmissionsInterface $sent,
        private AnswersByRoleInterface $answers,
        private ?PersonDetailsInterface $people = null,
    ) {
    }

    /**
     * Null when they cannot be kept.
     */
    public function of(Customer $customer): ?PersonDetails
    {
        $kept = $this->people?->of($customer->contactId);
        $given = $kept === null || $kept->hasAddress() ? null : $this->lastGiven($customer);

        return $kept === null || $given === null ? $kept : new PersonDetails(
            $kept->name,
            $kept->phone,
            (string) $given->text(FieldRole::BillingStreet, PersonDetails::MAX_STREET_LENGTH),
            (string) $given->text(FieldRole::BillingPostalCode, PersonDetails::MAX_POSTAL_CODE_LENGTH),
            (string) $given->text(FieldRole::BillingCity, PersonDetails::MAX_CITY_LENGTH),
            (string) $given->text(FieldRole::BillingCountry, 2),
        );
    }

    /**
     * What a form fills in for a field with this role.
     */
    public function answer(Customer $customer, FieldRole $role): mixed
    {
        $kept = $this->people?->of($customer->contactId);
        $saved = $kept === null || ! $kept->hasAddress() ? null : self::saved($kept, $role);

        return $saved ?? $this->lastGiven($customer)?->answer($role);
    }

    public function phone(Customer $customer): string
    {
        return $this->people?->of($customer->contactId)->phone ?? '';
    }

    public function change(Customer $customer, PersonDetails $details): void
    {
        $this->people?->change($customer->contactId, $details);
    }

    private static function saved(PersonDetails $details, FieldRole $role): ?string
    {
        return match ($role) {
            FieldRole::FirstName => $details->name->first,
            FieldRole::LastName => $details->name->last,
            FieldRole::BillingStreet => $details->street,
            FieldRole::BillingPostalCode => $details->postalCode,
            FieldRole::BillingCity => $details->city,
            FieldRole::BillingCountry => $details->country === '' ? null : $details->country,
            default => null,
        };
    }

    private function lastGiven(Customer $customer): ?RoleAnswers
    {
        $last = $this->sent->latestOf($customer->contactIds, true, 1)[0] ?? null;

        return $last === null ? null : $this->answers->of($last);
    }
}
