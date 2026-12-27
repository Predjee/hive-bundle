<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\FieldType;

/**
 * Set per field as the `role` config key. At most one field per form holds a role, and only outside repeatable groups
 * on a type that offers it (FieldTypeDefinitionInterface::getFieldRoles()).
 *
 * @api
 */
enum FieldRole: string
{
    case FirstName = 'first_name';
    case LastName = 'last_name';
    case BillingCountry = 'billing_country';
    case BillingRegion = 'billing_region';
    case BillingPostalCode = 'billing_postal_code';
    case BillingStreet = 'billing_street';
    case BillingCity = 'billing_city';
    case DeliveryName = 'delivery_name';
    case DeliveryStreet = 'delivery_street';
    case DeliveryPostalCode = 'delivery_postal_code';
    case DeliveryCity = 'delivery_city';
    case DeliveryCountry = 'delivery_country';
    case BuyerReference = 'buyer_reference';
    case CompanyName = 'company_name';
    case TaxId = 'tax_id';
    case ChamberOfCommerceNumber = 'chamber_of_commerce_number';
    case MailConsent = 'mail_consent';

    public static function fromConfig(mixed $value): ?self
    {
        return \is_string($value) ? self::tryFrom($value) : null;
    }

    /**
     * Offered while the seller charges tax.
     */
    public function isForTax(): bool
    {
        return match ($this) {
            self::TaxId, self::BillingRegion => true,
            self::FirstName, self::LastName, self::BillingCountry, self::BillingPostalCode, self::BillingStreet, self::BillingCity, self::DeliveryName, self::DeliveryStreet, self::DeliveryPostalCode, self::DeliveryCity, self::DeliveryCountry, self::CompanyName, self::BuyerReference, self::ChamberOfCommerceNumber, self::MailConsent => false,
        };
    }

    /**
     * Offered when the shop part is installed.
     */
    public function isForPayments(): bool
    {
        return match ($this) {
            self::FirstName, self::LastName, self::MailConsent => false,
            self::BillingCountry, self::BillingRegion, self::BillingPostalCode, self::BillingStreet, self::BillingCity, self::DeliveryName, self::DeliveryStreet, self::DeliveryPostalCode, self::DeliveryCity, self::DeliveryCountry, self::CompanyName, self::TaxId, self::BuyerReference, self::ChamberOfCommerceNumber => true,
        };
    }

    /**
     * Offered while the site keeps contacts, also without payments: which organisation they are of, and whether they may be mailed.
     */
    public function isForContacts(): bool
    {
        return \in_array($this, [self::CompanyName, self::TaxId, self::ChamberOfCommerceNumber, self::MailConsent], true);
    }
}
