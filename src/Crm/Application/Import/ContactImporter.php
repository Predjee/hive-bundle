<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Import;

use Psr\Clock\ClockInterface;
use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Application\People\LabelledPeopleInterface;
use Yiggle\Hive\Crm\Application\People\NewPerson;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;
use Yiggle\Hive\Crm\Application\People\PersonDetails;
use Yiggle\Hive\Crm\Application\People\PersonDetailsInterface;
use Yiggle\Hive\Crm\Application\People\PersonName;
use Yiggle\Hive\Crm\Domain\Model\MailConsent;

/**
 * Adds somebody from a list. Who is known keeps everything that is there, and what they said themselves about mailings.
 *
 * @internal
 */
final readonly class ContactImporter
{
    public function __construct(
        private PeopleInterface $people,
        private PersonDetailsInterface $details,
        private MailConsents $consents,
        private ClockInterface $clock,
        private ?LabelledPeopleInterface $labels = null,
    ) {
    }

    /**
     * @param list<string> $row
     */
    public function import(array $row, ImportOptions $options): ImportOutcome
    {
        $contact = ImportedContact::of($row, $options->columns);
        if ($contact->email === '') {
            return ImportOutcome::NoEmail;
        }
        $known = $this->people->ofEmail($contact->email);
        $person = $known ?? $this->people->add(new NewPerson($contact->email, $contact->details->name->first, $contact->details->name->last));
        $changed = $this->complete($person, $contact->details);
        $labels = array_values(array_unique([...$options->labels, ...$contact->labels]));
        $labels === [] || $this->labels?->label($person->id, $labels);
        if ($options->consent !== '' && $this->consents->lastOf($person->id) === null) {
            $this->consents->give(new MailConsent($person->id, null, $options->consent, $options->locale, null, $this->clock->now()), $person);
        }

        return match (true) {
            $known === null => ImportOutcome::Added,
            $changed => ImportOutcome::Completed,
            default => ImportOutcome::Known,
        };
    }

    /**
     * An address is one thing: a city of the list never comes with a street that was there.
     */
    private function complete(Person $person, PersonDetails $listed): bool
    {
        $now = $this->details->of($person->id);
        if ($now === null) {
            return false;
        }
        $address = $now->hasAddress() ? $now : $listed;
        $new = new PersonDetails(
            $now->name->first . $now->name->last === '' ? new PersonName($listed->name->first, $listed->name->last) : $now->name,
            $now->phone ?: $listed->phone,
            $address->street,
            $address->postalCode,
            $address->city,
            $address->country ?: $now->country,
        );
        if (serialize($new) === serialize($now)) {
            return false;
        }
        $this->details->change($person->id, $new);

        return true;
    }
}
