<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\EInvoice\Ubl;

use Yiggle\Hive\Invoicing\Domain\EInvoice\EInvoiceParty;

/**
 * Seller and buyer in Peppol BIS: endpoint, name, address, VAT number, legal entity and contact.
 *
 * @internal
 */
final readonly class UblPartyWriter
{
    private const string VAT = 'VAT';

    public function write(UblDocument $ubl, string $role, EInvoiceParty $party, bool $withVatNumber): void
    {
        $element = $ubl->group($ubl->group($ubl->root, $role), 'Party');
        if ($party->electronicAddress !== null) {
            $ubl->value($element, 'EndpointID', $party->electronicAddress->id, [
                'schemeID' => $party->electronicAddress->scheme,
            ]);
        }
        $ubl->value($ubl->group($element, 'PartyName'), 'Name', $party->name);
        $this->address($ubl, $element, $party);
        $vatNumber = $party->vatNumber();
        if ($withVatNumber && $vatNumber !== null) {
            $taxScheme = $ubl->group($element, 'PartyTaxScheme');
            $ubl->value($taxScheme, 'CompanyID', $vatNumber);
            $ubl->value($ubl->group($taxScheme, 'TaxScheme'), 'ID', self::VAT);
        }
        $legalEntity = $ubl->group($element, 'PartyLegalEntity');
        $ubl->value($legalEntity, 'RegistrationName', $party->name);
        $registration = $party->registration?->legalEntity;
        if ($registration !== null) {
            $ubl->value($legalEntity, 'CompanyID', $registration->id, [
                'schemeID' => $registration->scheme,
            ]);
        }
        if ($party->email !== null) {
            $ubl->value($ubl->group($element, 'Contact'), 'ElectronicMail', $party->email);
        }
    }

    private function address(UblDocument $ubl, \DOMElement $party, EInvoiceParty $of): void
    {
        $address = $ubl->group($party, 'PostalAddress');
        $ubl->optional($address, 'StreetName', $of->address->street);
        $ubl->optional($address, 'CityName', $of->address->city);
        $ubl->optional($address, 'PostalZone', $of->address->postalCode);
        $ubl->value($ubl->group($address, 'Country'), 'IdentificationCode', $of->address->countryCode);
    }
}
