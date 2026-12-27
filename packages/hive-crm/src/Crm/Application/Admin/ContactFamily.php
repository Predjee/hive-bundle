<?php

declare(strict_types=1);

namespace Yiggle\Hive\Crm\Application\Admin;

use Yiggle\Hive\Crm\Application\Consent\MailConsents;
use Yiggle\Hive\Crm\Application\Merging\MergedContacts;
use Yiggle\Hive\Crm\Application\People\PeopleInterface;
use Yiggle\Hive\Crm\Application\People\Person;

/**
 * What a contact's screen says about the person: who else they are and whether they may be mailed.
 *
 * @internal
 */
final readonly class ContactFamily
{
    public function __construct(
        private MergedContacts $merged,
        private PeopleInterface $people,
        private MailConsents $consents,
    ) {
    }

    /**
     * @return array{mergedInto: array<string, string|null>|null, merged: list<array<string, string|null>>, mailConsent: array<string, string|null>|null}
     */
    public function of(string $contactId): array
    {
        $head = $this->merged->headOf($contactId);
        $consent = $this->consents->lastOf($contactId);

        return [
            'mergedInto' => $head === $contactId ? null : self::row($this->people->find($head)),
            'merged' => array_values(array_filter(array_map(fn (string $id): ?array => self::row($this->people->find($id)), \array_slice($this->merged->allOf($contactId), 1)))),
            'mailConsent' => $consent === null ? null : [
                'words' => $consent->getWords(),
                'givenAt' => $consent->getGivenAt()->format(\DATE_ATOM),
                'withdrawnAt' => $consent->getWithdrawnAt()?->format(\DATE_ATOM),
            ],
        ];
    }

    /**
     * @return ($person is null ? null : array<string, string|null>)
     */
    public static function row(?Person $person): ?array
    {
        return $person === null ? null : [
            'id' => $person->id,
            'name' => $person->name,
            'email' => $person->email,
            'url' => $person->url,
        ];
    }
}
