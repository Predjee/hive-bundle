<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Import;

/**
 * What a column of a list of people can hold.
 *
 * @internal
 */
enum ContactColumn: string
{
    case Email = 'email';
    case FirstName = 'first_name';
    case LastName = 'last_name';
    /**
     * First and last name in one.
     */
    case Name = 'name';
    case Phone = 'phone';
    case Street = 'street';
    case PostalCode = 'postal_code';
    case City = 'city';
    case Country = 'country';
    case Labels = 'labels';

    /**
     * The column a header names, in the languages people save lists in most.
     */
    public static function named(string $header): ?self
    {
        $name = (string) preg_replace('/[^a-z]/', '', strtr(mb_strtolower($header), [
            'é' => 'e',
            'è' => 'e',
            'ü' => 'u',
            'ß' => 'ss',
        ]));

        return array_find(self::cases(), static fn (self $column): bool => \in_array($name, $column->headers(), true));
    }

    /**
     * @return list<string>
     */
    private function headers(): array
    {
        return match ($this) {
            self::Email => ['email', 'mail', 'emailaddress', 'emailadres', 'mailadres', 'mailadresse', 'courriel', 'adressemail', 'emailadresse'],
            self::FirstName => ['firstname', 'givenname', 'voornaam', 'vorname', 'prenom', 'fname'],
            self::LastName => ['lastname', 'surname', 'familyname', 'achternaam', 'nachname', 'nomdefamille', 'lname'],
            self::Name => ['name', 'fullname', 'naam', 'volledigenaam', 'contact', 'nom', 'displayname'],
            self::Phone => ['phone', 'phonenumber', 'telephone', 'mobile', 'telefoon', 'telefoonnummer', 'mobiel', 'telefon', 'handy', 'tel'],
            self::Street => ['street', 'address', 'streetaddress', 'addressline', 'adres', 'straat', 'strasse', 'adresse', 'rue'],
            self::PostalCode => ['postalcode', 'postcode', 'zip', 'zipcode', 'plz', 'postleitzahl', 'codepostal'],
            self::City => ['city', 'town', 'plaats', 'woonplaats', 'stad', 'ort', 'stadt', 'ville'],
            self::Country => ['country', 'countrycode', 'land', 'pays'],
            self::Labels => ['labels', 'label', 'tags', 'tag', 'groep', 'group', 'groups', 'gruppe'],
        };
    }
}
